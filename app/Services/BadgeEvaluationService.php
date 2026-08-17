<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\Child;
use App\Notifications\BadgeEarned;
use Illuminate\Support\Facades\DB;

class BadgeEvaluationService
{
    public function __construct(private ChildHealthSummaryService $summaryService) {}

    /**
     * Check every active badge against the child's current records and award any
     * that are met but not yet earned. Awards are idempotent.
     *
     * @return array<int, Badge> newly awarded badges
     */
    public function evaluateForChild(Child $child): array
    {
        $child->load([
            'vaccinations',
            'childGrowthRecords',
            'childVitaminRecords',
            'childDewormingRecords',
            'badges',
        ]);

        $awardedIds = $child->badges->modelKeys();

        $newlyAwarded = [];

        Badge::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->each(function (Badge $badge) use ($child, $awardedIds, &$newlyAwarded) {
                if (in_array($badge->id, $awardedIds, true)) {
                    return;
                }

                if (! $this->criteriaMet($badge, $child)) {
                    return;
                }

                $child->badges()->attach($badge->id, ['awarded_at' => now()]);
                $newlyAwarded[] = $badge;
                $this->notifyParent($child, $badge);
            });

        // Reflect newly attached rows so callers can read the relation immediately.
        $child->setRelation('badges', $child->badges()->get());

        return $newlyAwarded;
    }

    public function badgesForChild(Child $child): array
    {
        return $child->badges()
            ->orderByPivot('awarded_at')
            ->get()
            ->map(fn (Badge $badge) => $this->payload($badge))
            ->values()
            ->all();
    }

    public function newlyAwardedForChild(Child $child): array
    {
        return $child->badges()
            ->wherePivotNull('seen_at')
            ->orderByPivot('awarded_at')
            ->get()
            ->map(fn (Badge $badge) => $this->payload($badge))
            ->values()
            ->all();
    }

    public function markBadgesSeen(Child $child): void
    {
        DB::table('child_badges')
            ->where('child_id', $child->id)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);
    }

    // ─── Criteria evaluation ──────────────────────────────

    private function criteriaMet(Badge $badge, Child $child): bool
    {
        return match ($badge->criteria_type) {
            'vaccination_complete' => $this->vaccinationCompleteMet($child, $badge->criteria_config ?? []),
            'attendance_streak' => $this->attendanceStreakMet($child, $badge->criteria_config ?? []),
            'growth_milestone' => $this->growthMilestoneMet($child, $badge->criteria_config ?? []),
            'schedule_complete' => $this->summaryService->scheduleIsComplete($child),
            default => false,
        };
    }

    private function vaccinationCompleteMet(Child $child, array $config): bool
    {
        $progress = $this->summaryService->vaccinationCompletion($child);

        $requiresSpecificVaccines = ! empty($config['specific_vaccines'] ?? []);
        $requiresDoseCount = array_key_exists('required_doses', $config);

        if ($requiresDoseCount && $progress['total_doses_given'] < (int) $config['required_doses']) {
            return false;
        }

        if ($requiresSpecificVaccines) {
            foreach ($config['specific_vaccines'] as $vaccineName) {
                $detail = collect($progress['vaccines'])->firstWhere('vaccine_name', $vaccineName);
                if (! $detail || ! $detail['is_complete']) {
                    return false;
                }
            }
        }

        if (! $requiresDoseCount && ! $requiresSpecificVaccines) {
            return $progress['completion_percent'] === 100;
        }

        return true;
    }

    private function attendanceStreakMet(Child $child, array $config): bool
    {
        $requiredVisits = max(1, (int) ($config['required_visits'] ?? 1));

        $visits = $child->childGrowthRecords;

        if (isset($config['window_months'])) {
            $since = now()->subMonths((int) $config['window_months']);
            $visits = $visits->filter(fn ($record) => $record->visit_date?->gte($since));
        }

        return $visits->count() >= $requiredVisits;
    }

    private function growthMilestoneMet(Child $child, array $config): bool
    {
        if (isset($config['age_months']) && $child->age_in_months < (int) $config['age_months']) {
            return false;
        }

        $latest = $child->childGrowthRecords->sortByDesc('visit_date')->first();

        if (isset($config['weight_kg']) && (! $latest || (float) $latest->weight_kg < (float) $config['weight_kg'])) {
            return false;
        }

        if (isset($config['growth_status']) && (! $latest || $latest->growth_status !== $config['growth_status'])) {
            return false;
        }

        return true;
    }

    private function notifyParent(Child $child, Badge $badge): void
    {
        $parent = $child->patient?->user;

        if ($parent) {
            $parent->notify(new BadgeEarned($child, $badge));
        }
    }

    private function payload(Badge $badge): array
    {
        $awardedAt = $badge->pivot?->awarded_at ?? null;

        if ($awardedAt instanceof \DateTimeInterface) {
            $awardedAt = $awardedAt->toIso8601String();
        }

        return [
            'id' => $badge->id,
            'slug' => $badge->slug,
            'name' => $badge->name,
            'description' => $badge->description,
            'icon' => $badge->icon,
            'awarded_at' => $awardedAt,
        ];
    }
}
