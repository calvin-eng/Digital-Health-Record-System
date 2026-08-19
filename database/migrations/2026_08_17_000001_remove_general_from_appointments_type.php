<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'general' was the catch-all fallback for bookings created without an explicit
     * type. The tightened enum can no longer store it, so existing rows must be
     * reassigned rather than dropped. type is now required with no default, forcing
     * the secretary/RCH to pick one of the three clinical types at creation.
     */
    public function up(): void
    {
        // Reclassify legacy 'general' rows. 'antenatal' is the closest match: maternal/
        // antenatal consults dominate the general booking stream in this RCH clinic and,
        // after this change, no logic distinguishes the three types for these rows.
        DB::table('appointments')
            ->where('type', 'general')
            ->update(['type' => 'antenatal']);

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('type', ['antenatal', 'postnatal', 'vaccination'])
                ->nullable(false)
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        // NOTE: restores the enum and default, but rows reassigned away from 'general'
        // above are indistinguishable from rows that genuinely carried their new type,
        // so the original 'general' value is not recoverable here.
        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('type', ['antenatal', 'postnatal', 'vaccination', 'general'])
                ->default('general')
                ->change();
        });
    }
};
