<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

class MaternalProgressService
{
    /**
     * Count a patient's maternal visits of the type matching their current
     * patient_category and compare against the recommended count from
     * config/maternal-schedule.php. Pure display computation - no due-dates,
     * no reminders, no "overdue" concept.
     */
    public function forPatient(Patient $patient): array
    {
        $category = $patient->patient_category;
        $recommended = (int) Config::get("maternal-schedule.{$category}.recommended_visits", 0);

        $completed = $patient->maternalRecords()
            ->where('visit_type', $category)
            ->count();

        return [
            'category' => $category,
            'visits_completed' => $completed,
            'visits_recommended' => $recommended,
            'is_complete' => $recommended > 0 && $completed >= $recommended,
        ];
    }

    /**
     * Suggest the patient's next scheduled visit date from the checkpoint
     * schedule in config/maternal-schedule.php.
     *
     * Antenatal: the anchor is MAX(gestation_weeks) across all of the
     * patient's antenatal records (immune to a single mistyped low value);
     * the next WHO checkpoint week above that max yields the lead time, so the
     * suggestion is today + (next_checkpoint - max_weeks) weeks.
     *
     * Postnatal: the delivery-date anchor is the earliest child.dob. The next
     * prophylactic contact past today (24h, 48-72h, days 5-7, week 6) is
     * suggested. Returns null when no child anchor exists or the schedule is
     * exhausted - RCH can still book manually.
     */
    public function computeNextVisitDate(Patient $patient): ?Carbon
    {
        if ($patient->patient_category === 'postnatal') {
            return $this->nextPostnatalVisitDate($patient);
        }

        return $this->nextAntenatalVisitDate($patient);
    }

    private function nextAntenatalVisitDate(Patient $patient): ?Carbon
    {
        $maxWeeks = (int) $patient->maternalRecords()
            ->where('visit_type', 'antenatal')
            ->whereNotNull('gestation_weeks')
            ->max('gestation_weeks');

        $nextCheckpoint = collect(Config::get('maternal-schedule.antenatal.checkpoint_weeks', []))
            ->first(fn ($week) => (int) $week > $maxWeeks);

        if ($nextCheckpoint === null) {
            return null;
        }

        return now()->startOfDay()->addWeeks((int) $nextCheckpoint - $maxWeeks);
    }

    private function nextPostnatalVisitDate(Patient $patient): ?Carbon
    {
        if (! $patient->children()->exists()) {
            return null;
        }

        $earliestDob = $patient->children()->orderBy('dob')->value('dob');

        if ($earliestDob === null) {
            return null;
        }

        $anchor = Carbon::parse($earliestDob);
        $today = now()->startOfDay();

        $nextOffset = collect(Config::get('maternal-schedule.postnatal.postnatal_offsets_days', []))
            ->first(fn ($offset) => $anchor->copy()->addDays((int) $offset)->gt($today));

        if ($nextOffset === null) {
            return null;
        }

        return $anchor->copy()->addDays((int) $nextOffset);
    }
}
