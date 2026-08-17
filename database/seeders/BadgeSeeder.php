<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'slug' => 'first-vaccine',
                'name' => 'First Steps',
                'description' => 'First vaccine recorded \u2014 a great start on your child\u2019s health journey.',
                'icon' => 'syringe',
                'criteria_type' => 'vaccination_complete',
                'criteria_config' => ['required_doses' => 1],
            ],
            [
                'slug' => 'halfway-vaccinated',
                'name' => 'Halfway There',
                'description' => 'Half of the vaccination schedule is complete. Keep going!',
                'icon' => 'progress',
                'criteria_type' => 'vaccination_complete',
                'criteria_config' => ['required_doses' => 8],
            ],
            [
                'slug' => 'fully-vaccinated',
                'name' => 'Fully Vaccinated',
                'description' => 'All routine vaccinations are up to date.',
                'icon' => 'shield',
                'criteria_type' => 'vaccination_complete',
                'criteria_config' => ['required_doses' => 16],
            ],
            [
                'slug' => 'attendance-3',
                'name' => 'Keeping Up',
                'description' => 'Attended 3 growth-monitoring checkups in the last 12 months.',
                'icon' => 'calendar',
                'criteria_type' => 'attendance_streak',
                'criteria_config' => ['required_visits' => 3, 'window_months' => 12],
            ],
            [
                'slug' => 'attendance-6',
                'name' => 'On Track',
                'description' => 'Attended 6 growth-monitoring checkups. Excellent consistency!',
                'icon' => 'star',
                'criteria_type' => 'attendance_streak',
                'criteria_config' => ['required_visits' => 6, 'window_months' => 24],
            ],
            [
                'slug' => 'one-year-checked',
                'name' => 'One Year Checked',
                'description' => 'Your child reached 12 months of age.',
                'icon' => 'cake',
                'criteria_type' => 'growth_milestone',
                'criteria_config' => ['age_months' => 12],
            ],
            [
                'slug' => 'rch-schedule-complete',
                'name' => 'RCH Schedule Complete',
                'description' => 'Your child completed the full RCH schedule \u2014 vaccinations, vitamin A and deworming. Congratulations!',
                'icon' => 'celebration',
                'criteria_type' => 'schedule_complete',
                'criteria_config' => [],
            ],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(['slug' => $badge['slug']], $badge);
        }
    }
}
