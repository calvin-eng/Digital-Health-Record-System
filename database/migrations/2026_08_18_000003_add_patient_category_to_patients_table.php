<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->enum('patient_category', ['antenatal', 'postnatal'])
                ->default('antenatal')
                ->after('medical_notes');
        });

        // Backfill: any patient who already has at least one (non-deleted) child
        // is treated as postnatal. Patients without children stay 'antenatal'
        // (the column default).
        $patientIds = DB::table('children')
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('patient_id');

        if ($patientIds->isNotEmpty()) {
            DB::table('patients')
                ->whereIn('id', $patientIds)
                ->update(['patient_category' => 'postnatal']);
        }
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('patient_category');
        });
    }
};
