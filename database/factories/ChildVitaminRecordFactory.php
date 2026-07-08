<?php

namespace Database\Factories;

use App\Models\ChildVitaminRecord;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildVitaminRecordFactory extends Factory
{
    protected $model = ChildVitaminRecord::class;

    public function definition(): array
    {
        return [
            'child_id'        => Child::factory(),
            'given_date'      => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'month_milestone' => fake()->randomElement([6, 12, 18, 24, 30, 36, 42, 48, 54]),
            'dose_number'     => 1,
            'recorded_by'     => User::factory(),
        ];
    }
}
