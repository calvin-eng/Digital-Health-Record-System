<?php

use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\AppointmentRequestOutcome;
use Illuminate\Support\Facades\Notification;

function makeClinicRequestParent(): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);

    return [$user, $patient];
}

function makeClinicRequest(User $user, Patient $patient, array $attrs = []): AppointmentRequest
{
    return AppointmentRequest::create(array_merge([
        'patient_id' => $patient->id,
        'requested_by' => $user->id,
        'symptom' => 'fever',
        'preferred_date' => now()->addDays(3)->toDateString(),
        'status' => 'pending',
    ], $attrs));
}

test('secretary can view pending clinic requests', function () {
    [$user, $patient] = makeClinicRequestParent();
    makeClinicRequest($user, $patient);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-requests.index'))
        ->assertOk()
        ->assertSee($patient->name)
        ->assertSee('Fever');
});

test('secretary approving a clinic request creates a consultation appointment and notifies the parent', function () {
    Notification::fake();

    [$user, $patient] = makeClinicRequestParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $request = makeClinicRequest($user, $patient);

    $this->actingAs($secretary)
        ->post(route('secretary.clinic-requests.approve', $request), [
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $appointment = Appointment::first();

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'patient_id' => $patient->id,
        'created_by' => $secretary->id,
        'type' => 'consultation',
        'status' => 'pending',
    ]);
    expect($appointment->notes)->toContain('Fever');

    $this->assertDatabaseHas('appointment_requests', [
        'id' => $request->id,
        'status' => 'approved',
        'reviewed_by' => $secretary->id,
        'resulting_appointment_id' => $appointment->id,
    ]);

    Notification::assertSentTo($user, AppointmentRequestOutcome::class);
});

test('secretary approving a clinic request with custom symptom records it in the appointment notes', function () {
    [$user, $patient] = makeClinicRequestParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $request = makeClinicRequest($user, $patient, [
        'symptom' => 'other',
        'custom_symptom' => 'persistent headache',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.clinic-requests.approve', $request), [
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'type' => 'consultation',
        'notes' => 'Clinic request: persistent headache',
    ]);
});

test('secretary rejecting a clinic request leaves the request rejected and notifies the parent', function () {
    Notification::fake();

    [$user, $patient] = makeClinicRequestParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $request = makeClinicRequest($user, $patient);

    $this->actingAs($secretary)
        ->post(route('secretary.clinic-requests.reject', $request))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('appointment_requests', [
        'id' => $request->id,
        'status' => 'rejected',
        'reviewed_by' => $secretary->id,
    ]);
    $this->assertDatabaseCount('appointments', 0);

    Notification::assertSentTo($user, AppointmentRequestOutcome::class);
});

test('an already actioned clinic request cannot be approved again', function () {
    [$user, $patient] = makeClinicRequestParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $request = makeClinicRequest($user, $patient, ['status' => 'rejected']);

    $this->actingAs($secretary)
        ->post(route('secretary.clinic-requests.approve', $request), [
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
        ])
        ->assertStatus(409);

    $this->assertDatabaseCount('appointments', 0);
});
