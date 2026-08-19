<?php

use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\NewAppointmentRequest;
use Illuminate\Support\Facades\Notification;

function makeAppointmentRequestParent(): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);

    return [$user, $patient];
}

function appointmentRequestAuthHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test-token')->plainTextToken];
}

test('parent can submit a clinic visit request', function () {
    [$user, $patient] = makeAppointmentRequestParent();

    $response = $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'fever',
            'preferred_date' => now()->addDays(3)->toDateString(),
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('message', 'Clinic visit request submitted.')
        ->assertJsonPath('request.symptom', 'fever')
        ->assertJsonPath('request.status', 'pending');

    $this->assertDatabaseHas('appointment_requests', [
        'patient_id' => $patient->id,
        'requested_by' => $user->id,
        'symptom' => 'fever',
        'status' => 'pending',
    ]);

    expect(AppointmentRequest::first()->preferred_date->toDateString())
        ->toBe(now()->addDays(3)->toDateString());
});

test('custom symptom is required when symptom is other', function () {
    [$user] = makeAppointmentRequestParent();

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'other',
            'preferred_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertStatus(422);
});

test('symptom must be one of the allowed values', function () {
    [$user] = makeAppointmentRequestParent();

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'wheezing',
            'preferred_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertStatus(422);
});

test('preferred date is required and must not be in the past', function () {
    [$user] = makeAppointmentRequestParent();

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'cough',
        ])
        ->assertStatus(422);

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'cough',
            'preferred_date' => now()->subDay()->toDateString(),
        ])
        ->assertStatus(422);
});

test('all active rch staff are notified when a request is submitted', function () {
    Notification::fake();

    [$user] = makeAppointmentRequestParent();
    $rchOne = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $rchTwo = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    User::factory()->create(['role' => 'rch', 'is_active' => false]);

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'rash',
            'preferred_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertStatus(201);

    Notification::assertSentTo($rchOne, NewAppointmentRequest::class);
    Notification::assertSentTo($rchTwo, NewAppointmentRequest::class);
    Notification::assertNotSentTo(
        User::where('role', 'rch')->where('is_active', false)->first(),
        NewAppointmentRequest::class
    );
});

test('parent without a linked patient record cannot submit a request', function () {
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);

    $this->withHeaders(appointmentRequestAuthHeaders($user))
        ->postJson('/api/appointment-requests', [
            'symptom' => 'diarrhea',
            'preferred_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertStatus(404);
});
