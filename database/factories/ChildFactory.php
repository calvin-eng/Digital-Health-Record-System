<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChildFactory extends Factory
{
    protected $model = Child::class;

    public function definition(): array
    {
        return [
            'patient_id'      => Patient::factory(),
            'name'            => fake()->firstName(),
            'dob'             => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'gender'          => fake()->randomElement(['male', 'female']),
            'birth_weight_kg' => fake()->randomFloat(2, 2.5, 4.5),
        ];
    }
}
