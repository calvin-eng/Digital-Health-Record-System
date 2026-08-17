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
        $vitaminA = $this->milestoneProgress($ageMonths, $child->childVitaminRecords, [6, 12, 18, 24, 30, 36, 42, 48, 54]);
        $deworming = $this->milestoneProgress($ageMonths, $child->childDewormingRecords, [12, 18, 24, 30, 36, 42, 48, 54]);
        $growth = $this->growthMonitoring($child->childGrowthRecords);

        $overallPercent = $this->weightedAverage([
            $vaccinations['completion_percent'],
            $vitaminA['completion_percent'],
            $deworming['completion_percent'],
            $growth['completion_percent'],
        ], [35, 15, 15, 35]);

        $cardColor = $overallPercent >= 80 ? 'green' : ($overallPercent >= 50 ? 'amber' : 'red');

        return [
            'overall_completion_percent' => $overallPercent,
            'card_color' => $cardColor,
            'vaccinations' => $vaccinations,
            'vitamin_a' => $vitaminA,
            'deworming' => $deworming,
            'growth' => $growth,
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
            [6, 12, 18, 24, 30, 36, 42, 48, 54]
        );
        $deworming = $this->milestoneProgress(
            $child->age_in_months,
            $child->childDewormingRecords,
            [12, 18, 24, 30, 36, 42, 48, 54]
        );

        return $vaccinations['completion_percent'] === 100
            && $vitaminA['completion_percent'] === 100
            && $deworming['completion_percent'] === 100;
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
        $percent = $dueCount > 0 ? (int) round(($completedCount / $dueCount) * 100) : 100;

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

    private function weightedAverage(array $percentages, array $weights): int
    {
        $totalWeight = array_sum($weights);
        if ($totalWeight === 0) {
            return 0;
        }

        $sum = 0;
        foreach ($percentages as $i => $pct) {
            $sum += $pct * ($weights[$i] ?? 0);
        }

        return (int) round($sum / $totalWeight);
    }
}
