<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->tinyInteger('dose_number')->nullable()->after('vaccine_name');
            $table->tinyInteger('scheduled_age_weeks')->nullable()->after('dose_number');
            $table->tinyInteger('scheduled_age_months')->nullable()->after('scheduled_age_weeks');
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropColumn(['dose_number', 'scheduled_age_weeks', 'scheduled_age_months']);
        });
    }
};
