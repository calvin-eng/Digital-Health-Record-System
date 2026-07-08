<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class VaccineScheduleSeeder extends Seeder
{
    public function run(): void
    {
        // Vaccine schedule is stored as config/vaccine-schedule.php
        // This seeder exists as a reference/documentation placeholder.
        // No database table is used — the config is the source of truth.
        $this->command->info('Vaccine schedule is defined in config/vaccine-schedule.php');
    }
}
