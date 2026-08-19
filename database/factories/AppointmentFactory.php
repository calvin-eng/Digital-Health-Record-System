<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'rch_user_id' => User::factory(),
            'created_by' => User::factory(),
            'scheduled_at' => fake()->dateTimeBetween('+1 day', '+1 week'),
            'status' => 'pending',
            'type' => 'antenatal',
        ];
    }
}
