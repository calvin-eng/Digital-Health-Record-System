<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;

function makeParentWithAppointments(array $appointments = []): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);

    foreach ($appointments as $attrs) {
        Appointment::create(array_merge([
            'patient_id' => $patient->id,
            'created_by' => $user->id,
            'scheduled_at' => now()->subWeek()->format('Y-m-d H:i:s'),
            'status' => 'confirmed',
            'type' => 'vaccination',
        ], $attrs));
    }

    return [$user, $patient];
}

test('parent badge is gold with full attendance', function () {
    [$user] = makeParentWithAppointments([
        ['status' => 'completed'],
        ['status' => 'completed'],
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/badge')
        ->assertOk()
        ->assertJson([
            'tier' => 'gold',
            'stars' => 5,
            'attendance_rate' => 100,
            'completed' => 2,
            'missed' => 0,
        ]);
});

test('parent badge tiers follow the 90/70 thresholds', function () {
    [$user] = makeParentWithAppointments([
        ['status' => 'completed', 'scheduled_at' => now()->subWeeks(4)->format('Y-m-d H:i:s')],
        ['status' => 'completed', 'scheduled_at' => now()->subWeeks(3)->format('Y-m-d H:i:s')],
        ['status' => 'completed', 'scheduled_at' => now()->subWeeks(2)->format('Y-m-d H:i:s')],
        // Confirmed but already passed → missed.
        ['status' => 'confirmed', 'scheduled_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/badge')
        ->assertOk()
        ->assertJson([
            'tier' => 'silver',
            'attendance_rate' => 75,
            'completed' => 3,
            'missed' => 1,
        ]);
});

test('parent badge excludes pending and future appointments', function () {
    [$user] = makeParentWithAppointments([
        ['status' => 'completed'],
        ['status' => 'pending'],
        ['status' => 'confirmed', 'scheduled_at' => now()->addWeek()->format('Y-m-d H:i:s')],
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/badge')
        ->assertOk()
        ->assertJson([
            'tier' => 'gold',
            'attendance_rate' => 100,
            'completed' => 1,
            'missed' => 0,
        ]);
});

test('parent badge with no resolved appointments is bronze with zero rate', function () {
    [$user] = makeParentWithAppointments([
        ['status' => 'pending'],
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/badge')
        ->assertOk()
        ->assertJson([
            'tier' => 'bronze',
            'stars' => 0,
            'attendance_rate' => 0,
            'completed' => 0,
            'missed' => 0,
        ]);
});
