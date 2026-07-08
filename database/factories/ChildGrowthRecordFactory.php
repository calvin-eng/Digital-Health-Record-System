<?php

namespace Database\Factories;

use App\Models\ChildGrowthRecord;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildGrowthRecordFactory extends Factory
{
    protected $model = ChildGrowthRecord::class;

    public function definition(): array
    {
        return [
            'child_id'      => Child::factory(),
            'visit_date'    => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'weight_kg'     => fake()->randomFloat(2, 3.0, 20.0),
            'height_cm'     => fake()->optional(0.7, null)->randomFloat(2, 40, 120),
            'growth_status' => fake()->randomElement(['nzuri', 'hafifu', 'mbaya']),
            'return_date'   => fake()->optional(0.5, null)->dateTimeBetween('now', '+3 months')?->format('Y-m-d'),
            'notes'         => fake()->optional(0.5, null)->sentence(),
            'recorded_by'   => User::factory(),
        ];
    }
}
