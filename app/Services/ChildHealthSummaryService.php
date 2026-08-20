<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Facades\Config;

class ChildHealthSummaryService
{
    private function normalizeBaseName(string $name): string
    {
        if (preg_match('/^([A-Za-z0-9\-]+?)\s*\d+$/', $name, $m)) {
            return $m[1];
        }

        return $name;
    }

    public function forChild(Child $child): array
    {
        $ageMonths = $child->age_in_months;
        $schedule = Config::get('vaccine-schedule');

        $vaccinations = $this->vaccinationProgress($child, $schedule);
        $vitaminA = $this->milestoneProgress($ageMonths, $child->childVitaminRecords, Config::get('vitamin-schedule.milestones'));
        $deworming = $this->milestoneProgress($ageMonths, $child->childDewormingRecords, Config::get('deworming-schedule.milestones'));
        $growth = $this->growthMonitoring($child->childGrowthRecords);

        // Exclude not-yet-applicable categories and renormalize remaining weights.
        // Categories with nothing due yet report 0 (not 100), so a newborn with no
        // care recorded is never shown as 100% complete, and scheduleIsComplete()
        // stays false until every milestone is actually reached.
        $overallPercent = $this->weightedAverage(
            [
                $vaccinations['completion_percent'],
                $vitaminA['completion_percent'],
                $deworming['completion_percent'],
                $growth['completion_percent'],
            ],
            [35, 15, 15, 35],
            [
                $this->vaccinationsApplicable($child, $schedule),
                $vitaminA['milestones_due'] > 0,
                $deworming['milestones_due'] > 0,
                $this->growthApplicable($child),
            ]
        );

        $cardColor = $overallPercent >= 80 ? 'green' : ($overallPercent >= 50 ? 'amber' : 'red');

        $attendance = $this->clinicAttendance($child->childGrowthRecords);

        return [
            'overall_completion_percent' => $overallPercent,
            'card_color' => $cardColor,
            'vaccinations' => $vaccinations,
            'vitamin_a' => $vitaminA,
            'deworming' => $deworming,
            'growth' => $growth,
            'attendance_tier' => $attendance['tier'],
            'attendance_stars' => $attendance['stars'],
            'attendance_rate' => $attendance['attendance_rate'],
            'attendance_completed' => $attendance['completed'],
            'attendance_missed' => $attendance['missed'],
        ];
    }

    /**
     * Lightweight accessor for the same "Overall Progress" figure used on the
     * Child Health Card ring, without the full breakdown.
     */
    public function overallProgressPercent(Child $child): int
    {
        return $this->forChild($child)['overall_completion_percent'];
    }

    public function vaccinationCompletion(Child $child): array
    {
        return $this->vaccinationProgress($child, Config::get('vaccine-schedule'));
    }

    public function scheduleIsComplete(Child $child): bool
    {
        $child->loadMissing([
            'vaccinations',
            'childVitaminRecords',
            'childDewormingRecords',
        ]);

        $vaccinations = $this->vaccinationProgress($child, Config::get('vaccine-schedule'));
        $vitaminA = $this->milestoneProgress(
            $child->age_in_months,
            $child->childVitaminRecords,
            Config::get('vitamin-schedule.milestones')
        );
        $deworming = $this->milestoneProgress(
            $child->age_in_months,
            $child->childDewormingRecords,
            Config::get('deworming-schedule.milestones')
        );

        return $vaccinations['completion_percent'] === 100
            && $vitaminA['completion_percent'] === 100
            && $deworming['completion_percent'] === 100;
    }

    /**
     * Aggregate every open vaccination / vitamin A / deworming item across all
     * children into a flat, secretary-facing "due for clinic" list.
     *
     * Returned rows (arrays) carry:
     * - child_id, child_name, patient_id, patient_name, patient_reg_number
     * - category (vaccination|vitamin|deworming), item, detail
     * - due_date ("Y-m-d"), overdue (bool), bookable (bool)
     */
    public function childrenDueForClinic(): array
    {
        $children = Child::query()
            ->with(['patient', 'vaccinations', 'childVitaminRecords', 'childDewormingRecords'])
            ->get();

        $rows = [];

        foreach ($children as $child) {
            foreach ($this->dueVaccinationRows($child) as $row) {
                $rows[] = $row;
            }

            foreach ($this->dueMilestoneRows(
                $child,
                'vitamin',
                'Vitamin A',
                Config::get('vitamin-schedule.milestones', []),
                $child->childVitaminRecords->pluck('month_milestone')->all()
            ) as $row) {
                $rows[] = $row;
            }

            foreach ($this->dueMilestoneRows(
                $child,
                'deworming',
                'Deworming',
                Config::get('deworming-schedule.milestones', []),
                $child->childDewormingRecords->pluck('month_milestone')->all()
            ) as $row) {
                $rows[] = $row;
            }
        }

        return collect($rows)
            ->sortBy(fn ($row) => [$row['overdue'] ? 0 : 1, $row['due_date']])
            ->values()
            ->all();
    }

    private function baseRow(Child $child): array
    {
        return [
            'child_id' => $child->id,
            'child_name' => $child->name,
            'patient_id' => $child->patient?->id,
            'patient_name' => $child->patient?->name,
            'patient_reg_number' => $child->patient?->reg_number,
        ];
    }

    private function dueVaccinationRows(Child $child): array
    {
        $rows = [];
        $dosesByBase = [];

        foreach ($child->vaccinations as $vax) {
            $base = $this->normalizeBaseName($vax->vaccine_name);
            $dosesByBase[$base][] = $vax;
        }

        foreach (Config::get('vaccine-schedule') as $vaccineName => $info) {
            $given = $dosesByBase[$vaccineName] ?? [];
            $expected = $info['doses'];

            if (count($given) >= $expected) {
                continue;
            }

            $nextDue = null;
            if (! empty($given)) {
                $last = collect($given)->sortByDesc('date_given')->first();
                $nextDue = $last->next_due;
            }

            if (! $nextDue) {
                continue;
            }

            $rows[] = array_merge($this->baseRow($child), [
                'category' => 'vaccination',
                'item' => $vaccineName,
                'detail' => 'Dose '.count($given).' of '.$expected,
                'due_date' => $nextDue->toDateString(),
                'overdue' => $nextDue->isPast(),
                'bookable' => true,
            ]);
        }

        return $rows;
    }

    private function dueMilestoneRows(Child $child, string $category, string $label, array $milestones, array $completed): array
    {
        $rows = [];
        $ageMonths = $child->age_in_months;

        foreach ($milestones as $month) {
            if ($month > $ageMonths || in_array($month, $completed, true)) {
                continue;
            }

            $rows[] = array_merge($this->baseRow($child), [
                'category' => $category,
                'item' => $label,
                'detail' => $month.' mo milestone',
                'due_date' => $child->dob->copy()->addMonths($month)->toDateString(),
                'overdue' => $month < $ageMonths,
                'bookable' => false,
            ]);
        }

        return $rows;
    }

    private function vaccinationProgress(Child $child, array $schedule): array
    {
        $vaccines = $child->vaccinations;
        $ageMonths = $child->age_in_months;

        $dosesByBase = [];
        foreach ($vaccines as $vax) {
            $base = $this->normalizeBaseName($vax->vaccine_name);
            $dosesByBase[$base][] = $vax;
        }

        $vaccineDetails = [];
        $totalExpected = 0;
        $totalGiven = 0;

        foreach ($schedule as $vaxName => $vaxInfo) {
            $expected = $vaxInfo['doses'];
            $given = count($dosesByBase[$vaxName] ?? []);
            $pending = max(0, $expected - $given);

            $lastGiven = null;
            $nextDue = null;
            if (! empty($dosesByBase[$vaxName])) {
                $sorted = collect($dosesByBase[$vaxName])->sortByDesc('date_given');
                $last = $sorted->first();
                $lastGiven = $last->date_given?->toDateString();
                $nextDue = $last->next_due?->toDateString();
            }

            $isComplete = $given >= $expected;
            $overdue = false;
            if (! $isComplete && $nextDue && now()->isAfter($nextDue)) {
                $overdue = true;
            }

            $totalExpected += $expected;
            $totalGiven += $given;

            $vaccineDetails[] = [
                'vaccine_name' => $vaxName,
                'doses_expected' => $expected,
                'doses_given' => $given,
                'doses_pending' => $pending,
                'last_given_date' => $lastGiven,
                'next_due_date' => $nextDue,
                'is_complete' => $isComplete,
                'overdue' => $overdue,
            ];
        }

        $completionPercent = $totalExpected > 0 ? (int) round(($totalGiven / $totalExpected) * 100) : 0;

        return [
            'vaccines' => $vaccineDetails,
            'total_doses_expected' => $totalExpected,
            'total_doses_given' => $totalGiven,
            'completion_percent' => min(100, $completionPercent),
        ];
    }

    private function milestoneProgress(int $ageMonths, $records, array $allMilestones): array
    {
        $dueMilestones = array_filter($allMilestones, fn ($m) => $m <= $ageMonths);
        $completedMonths = $records->pluck('month_milestone')->toArray();

        $completed = array_intersect($dueMilestones, $completedMonths);
        $pending = array_diff($dueMilestones, $completedMonths);
        $overdue = array_values(array_filter($pending, fn ($m) => $m < $ageMonths));

        $dueCount = count($dueMilestones);
        $completedCount = count($completed);
        // Guard the zero-denominator case: with no milestones due yet (e.g. a
        // newborn, or a child under the first vitamin/deworming age), there is no
        // meaningful ratio — report 0 instead of fabricating 100%.
        $percent = $dueCount > 0 ? (int) round(($completedCount / $dueCount) * 100) : 0;

        $details = [];
        foreach ($allMilestones as $ms) {
            $givenRecord = $records->firstWhere('month_milestone', $ms);
            $details[] = [
                'month' => $ms,
                'is_due' => $ms <= $ageMonths,
                'given' => $givenRecord?->given_date?->toDateString(),
                'overdue' => $ms <= $ageMonths && ! $givenRecord && $ms < $ageMonths,
            ];
        }

        return [
            'milestones_due' => count($dueMilestones),
            'milestones_completed' => $completedCount,
            'milestones_pending' => count($pending),
            'overdue_milestones' => array_values($overdue),
            'completion_percent' => min(100, $percent),
            'milestones' => $details,
        ];
    }

    private function growthMonitoring($records): array
    {
        $sorted = $records->sortByDesc('visit_date');
        $totalVisits = $records->count();
        $latest = $sorted->first();

        $weightTrend = $sorted->take(5)->map(fn ($r) => [
            'date' => $r->visit_date->toDateString(),
            'weight_kg' => (float) $r->weight_kg,
            'return_date' => $r->return_date?->toDateString(),
            'status' => $r->growth_status,
        ])->values()->toArray();

        $completionPercent = $totalVisits > 0 ? 100 : 0;

        return [
            'total_visits' => $totalVisits,
            'latest_visit' => $latest ? [
                'date' => $latest->visit_date->toDateString(),
                'weight' => (float) $latest->weight_kg,
                'weight_kg' => (float) $latest->weight_kg,
                'return_date' => $latest->return_date?->toDateString(),
                'status' => $latest->growth_status,
            ] : null,
            'weight_trend' => $weightTrend,
            'current_status' => $latest?->growth_status,
            'completion_percent' => $completionPercent,
        ];
    }

    /**
     * Child clinic attendance badge (§4.1).
     *
     * Mirrors the parent badge's "confirmed-but-passed = missed" rule using the
     * child's growth visits as its attendance record:
     * - completed: every growth record is an attended clinic visit;
     * - missed: a growth record whose staff-set return_date has passed without
     *   any later growth visit. Future return dates are still pending and
     *   excluded, exactly like upcoming appointments are for the parent.
     *
     * rate = completed / (completed + missed) * 100
     * Tier: Gold >= 90, Silver 70-89, Bronze < 70.
     * Stars: round(rate / 20), capped at 5.
     */
    private function clinicAttendance($records): array
    {
        $completed = $records->count();

        $missed = 0;
        foreach ($records as $record) {
            $returnDate = $record->return_date;
            if ($returnDate && $returnDate->isPast()) {
                $followedByLaterVisit = $records->contains(
                    fn ($later) => $later->visit_date->greaterThan($record->visit_date)
                );
                if (! $followedByLaterVisit) {
                    $missed++;
                }
            }
        }

        $rate = ($completed + $missed) > 0
            ? (int) round(($completed / ($completed + $missed)) * 100)
            : 0;

        return [
            'tier' => $rate >= 90 ? 'gold' : ($rate >= 70 ? 'silver' : 'bronze'),
            'stars' => min(5, (int) round($rate / 20)),
            'attendance_rate' => $rate,
            'completed' => $completed,
            'missed' => $missed,
        ];
    }

    /**
     * Vaccinations are applicable once at least one age-appropriate dose slot
     * has been reached (e.g. birth doses for a newborn). Lifetime schedule size
     * is not used for this check.
     */
    private function vaccinationsApplicable(Child $child, array $schedule): bool
    {
        return $this->ageAppropriateExpectedDoses($child, $schedule) > 0;
    }

    /**
     * Growth monitoring is expected from birth (first clinic / RCH visit).
     */
    private function growthApplicable(Child $child): bool
    {
        return $child->dob !== null && $child->dob->lte(now());
    }

    /**
     * Count schedule slots the child has already reached by calendar age.
     */
    private function ageAppropriateExpectedDoses(Child $child, array $schedule): int
    {
        $count = 0;
        foreach ($schedule as $info) {
            foreach ($info['schedule'] ?? [] as $slot) {
                if ($this->hasReachedScheduleSlot($child->dob, $slot)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    private function hasReachedScheduleSlot($dob, string $slot): bool
    {
        if ($slot === 'birth') {
            return true;
        }

        if (str_starts_with($slot, 'week_')) {
            return now()->greaterThanOrEqualTo($dob->copy()->addWeeks((int) substr($slot, 5)));
        }

        if (str_starts_with($slot, 'month_')) {
            return now()->greaterThanOrEqualTo($dob->copy()->addMonths((int) substr($slot, 6)));
        }

        return false;
    }

    /**
     * Weighted average of category percents. When $applicable is provided,
     * inapplicable categories are omitted and remaining weights are renormalized
     * to sum to 100. If none are applicable, returns 0.
     *
     * @param  list<int>        $percentages
     * @param  list<int>        $weights
     * @param  list<bool>|null  $applicable
     */
    private function weightedAverage(array $percentages, array $weights, ?array $applicable = null): int
    {
        $sum = 0;
        $totalWeight = 0;

        foreach ($percentages as $i => $pct) {
            if ($applicable !== null && empty($applicable[$i])) {
                continue;
            }

            $weight = $weights[$i] ?? 0;
            $sum += $pct * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight === 0) {
            return 0;
        }

        return (int) round($sum / $totalWeight);
    }
}
