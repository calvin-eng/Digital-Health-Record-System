<?php

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\AppointmentChangeApproved;
use App\Notifications\AppointmentChangeOutcome;
use Illuminate\Support\Facades\Notification;

function makeParent(): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);

    return [$user, $patient];
}

function makeAppointment(array $attrs = []): Appointment
{
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    return Appointment::create(array_merge([
        'patient_id' => Patient::factory()->create()->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ], $attrs));
}

function authHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test-token')->plainTextToken];
}

// ─── Parent request creation ─────────────────────────────

test('parent can submit a change request for their own appointment', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);
    $oldDate = $appointment->scheduled_at->format('Y-m-d H:i:s');

    $response = $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'reschedule_conflict',
            'requested_date' => now()->addDays(10)->toDateString(),
        ]);

    $response->assertStatus(201);

    $this->assertDatabaseHas('appointment_change_requests', [
        'appointment_id' => $appointment->id,
        'requested_by' => $user->id,
        'reason' => 'reschedule_conflict',
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'scheduled_at' => $oldDate,
    ]);
});

test('parent cannot request a change for another patient appointment', function () {
    [$user] = makeParent();
    $appointment = makeAppointment();

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'cancel',
        ])
        ->assertStatus(403);
});

test('cancel request does not require a requested date', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'cancel',
        ])
        ->assertStatus(201);
});

test('reschedule request requires a requested date', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'reschedule_distance',
        ])
        ->assertStatus(422);
});

test('other reason requires a custom reason', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'other',
        ])
        ->assertStatus(422);
});

test('other reason with a custom reason does not require a requested date', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", [
            'reason' => 'other',
            'custom_reason' => 'Leave town for a family event',
        ])
        ->assertStatus(201)
        ->assertJsonPath('request.reason', 'other')
        ->assertJsonPath('request.custom_reason', 'Leave town for a family event')
        ->assertJsonPath('request.requested_date', null);
});

test('duplicate pending request is rejected', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    $payload = ['reason' => 'reschedule_conflict', 'requested_date' => now()->addDays(10)->toDateString()];

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", $payload)
        ->assertStatus(201);

    $this->withHeaders(authHeaders($user))
        ->postJson("/api/appointments/{$appointment->id}/request-change", $payload)
        ->assertStatus(422);
});

// ─── Secretary approve / reject ──────────────────────────

test('secretary approving a reschedule updates the appointment and notifies rch and parent', function () {
    Notification::fake();

    [$parent, $patient] = makeParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $appointment = makeAppointment([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'type' => 'vaccination',
        'scheduled_at' => '2026-08-10 09:00:00',
    ]);

    $changeRequest = AppointmentChangeRequest::create([
        'appointment_id' => $appointment->id,
        'requested_by' => $parent->id,
        'reason' => 'reschedule_conflict',
        'requested_date' => '2026-08-20',
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.appointment-requests.approve', $changeRequest))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'scheduled_at' => '2026-08-20 00:00:00',
        'rescheduled_from' => '2026-08-10 09:00:00',
    ]);

    $this->assertDatabaseHas('appointment_change_requests', [
        'id' => $changeRequest->id,
        'status' => 'approved',
        'reviewed_by' => $secretary->id,
    ]);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Appointment::class,
        'subject_id' => $appointment->id,
    ]);

    Notification::assertSentTo($rch, AppointmentChangeApproved::class);
    Notification::assertSentTo($parent, AppointmentChangeOutcome::class);
});

test('secretary approving a reschedule does not notify rch when no rch staff is assigned', function () {
    Notification::fake();

    [$parent, $patient] = makeParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    // Remainder of the original RCH-notification gate: all three appointment types
    // (antenatal, postnatal, vaccination) are clinical types, so the secretary's
    // approval only avoids notifying the RCH when none is assigned to the appointment.
    $appointment = makeAppointment([
        'patient_id' => $patient->id,
    ]);

    $changeRequest = AppointmentChangeRequest::create([
        'appointment_id' => $appointment->id,
        'requested_by' => $parent->id,
        'reason' => 'reschedule_distance',
        'requested_date' => '2026-08-20',
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.appointment-requests.approve', $changeRequest))
        ->assertRedirect();

    Notification::assertNotSentTo($rch, AppointmentChangeApproved::class);
    Notification::assertSentTo($parent, AppointmentChangeOutcome::class);
});

test('secretary rejecting a request leaves the appointment unchanged', function () {
    Notification::fake();

    [$parent, $patient] = makeParent();
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $appointment = makeAppointment([
        'patient_id' => $patient->id,
        'scheduled_at' => '2026-08-10 09:00:00',
    ]);

    $changeRequest = AppointmentChangeRequest::create([
        'appointment_id' => $appointment->id,
        'requested_by' => $parent->id,
        'reason' => 'cancel',
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.appointment-requests.reject', $changeRequest))
        ->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'scheduled_at' => '2026-08-10 09:00:00',
        'rescheduled_from' => null,
    ]);

    $this->assertDatabaseHas('appointment_change_requests', [
        'id' => $changeRequest->id,
        'status' => 'rejected',
        'reviewed_by' => $secretary->id,
    ]);

    Notification::assertNotSentTo($parent, AppointmentChangeApproved::class);
    Notification::assertSentTo($parent, AppointmentChangeOutcome::class);
});

test('secretary requests index lists pending change requests', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    AppointmentChangeRequest::create([
        'appointment_id' => $appointment->id,
        'requested_by' => $user->id,
        'reason' => 'reschedule_conflict',
        'requested_date' => '2026-08-20',
        'status' => 'pending',
    ]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index'))
        ->assertOk()
        ->assertSee($patient->name);
});

// ─── Appointments API payload ────────────────────────────

test('appointments api returns latest change request', function () {
    [$user, $patient] = makeParent();
    $appointment = makeAppointment(['patient_id' => $patient->id]);

    AppointmentChangeRequest::create([
        'appointment_id' => $appointment->id,
        'requested_by' => $user->id,
        'reason' => 'cancel',
        'status' => 'pending',
    ]);

    $this->withHeaders(authHeaders($user))
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.latest_change_request.status', 'pending')
        ->assertJsonPath('0.latest_change_request.reason', 'cancel');
});
