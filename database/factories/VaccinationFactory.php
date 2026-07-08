<?php

namespace Database\Factories;

use App\Models\Vaccination;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class VaccinationFactory extends Factory
{
    protected $model = Vaccination::class;

    public function definition(): array
    {
        return [
            'child_id'     => Child::factory(),
            'rch_user_id'  => User::factory(),
            'vaccine_name' => fake()->randomElement(['BCG', 'OPV1', 'OPV2', 'OPV3', 'OPV4', 'IPV', 'DTP-HepB-Hib 1', 'DTP-HepB-Hib 2', 'DTP-HepB-Hib 3', 'PCV13 1', 'PCV13 2', 'PCV13 3', 'Rotarix 1', 'Rotarix 2', 'MR 1', 'MR 2']),
            'date_given'   => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'next_due'     => fake()->optional(0.7, null)->dateTimeBetween('now', '+3 months')?->format('Y-m-d'),
            'batch_number' => fake()->optional(0.7, null)->bothify('BATCH-####'),
            'notes'        => fake()->optional(0.5, null)->sentence(),
        ];
    }
}
