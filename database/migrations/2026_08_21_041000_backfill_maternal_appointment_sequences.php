<?php

use App\Models\Appointment;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Appointment::query()
            ->whereNull('visit_sequence')
            ->whereIn('type', ['antenatal', 'postnatal'])
            ->orderBy('patient_id')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get()
            ->each(function (Appointment $appointment): void {
                $sequence = Appointment::query()
                    ->where('patient_id', $appointment->patient_id)
                    ->where('type', $appointment->type)
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($query) use ($appointment) {
                        $query->where('scheduled_at', '<', $appointment->scheduled_at)
                            ->orWhere(function ($query) use ($appointment) {
                                $query->where('scheduled_at', $appointment->scheduled_at)
                                    ->where('id', '<', $appointment->id);
                            });
                    })
                    ->count() + 1;

                $appointment->update(['visit_sequence' => $sequence]);
            });
    }

    public function down(): void
    {
        // Sequence values are domain data; this backfill is intentionally irreversible.
    }
};
