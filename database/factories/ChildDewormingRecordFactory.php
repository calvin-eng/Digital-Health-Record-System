<?php

namespace Database\Factories;

use App\Models\ChildDewormingRecord;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildDewormingRecordFactory extends Factory
{
    protected $model = ChildDewormingRecord::class;

    public function definition(): array
    {
        return [
            'child_id'        => Child::factory(),
            'given_date'      => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'month_milestone' => fake()->randomElement([12, 18, 24, 30, 36, 42, 48, 54]),
            'drug_used'       => fake()->optional()->randomElement(['Albendazole', 'Mebendazole']),
            'recorded_by'     => User::factory(),
        ];
    }
}
