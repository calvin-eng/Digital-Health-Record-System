<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory()->state(['role' => 'parent']),
            'reg_number'  => 'RCH-' . fake()->unique()->numerify('######'),
            'name'        => fake()->name('female'),
            'dob'         => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'gender'      => 'female',
            'phone'       => fake()->phoneNumber(),
            'address'     => fake()->address(),
            'next_of_kin' => fake()->name(),
        ];
    }
}
