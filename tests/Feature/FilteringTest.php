<?php

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Patient;
use App\Models\User;

// ─── Patients: search ────────────────────────────────────

test('secretary can search patients by name', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    Patient::factory()->create(['name' => 'Alice Wonder']);
    Patient::factory()->create(['name' => 'Bob Builder']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index', ['q' => 'alice']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

test('secretary can search patients by registration number', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    Patient::factory()->create(['name' => 'Alice Wonder', 'reg_number' => 'RCH-2026-0001']);
    Patient::factory()->create(['name' => 'Bob Builder', 'reg_number' => 'RCH-2026-0002']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index', ['q' => 'RCH-2026-0002']))
        ->assertOk()
        ->assertSee('Bob Builder')
        ->assertDontSee('Alice Wonder');
});

test('rch can search patients by name', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    Patient::factory()->create(['name' => 'Alice Wonder']);
    Patient::factory()->create(['name' => 'Bob Builder']);

    $this->actingAs($rch)
        ->get(route('rch.patients.index', ['q' => 'alice']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

// ─── Patients: date range ────────────────────────────────

test('patients can be filtered by registration date range', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    Patient::factory()->create(['name' => 'January Patient', 'created_at' => '2026-01-10 10:00:00']);
    Patient::factory()->create(['name' => 'March Patient', 'created_at' => '2026-03-10 10:00:00']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index', ['date_from' => '2026-02-01']))
        ->assertOk()
        ->assertSee('March Patient')
        ->assertDontSee('January Patient');
});

// ─── Patients: pagination preserves filters ─────────────

test('patient pagination keeps active filters in links', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    Patient::factory()->count(16)->create(['name' => 'Alice Wonder']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index', ['q' => 'alice']))
        ->assertOk()
        ->assertSee('page=2')
        ->assertSee('q=alice');
});

// ─── Appointments: status ────────────────────────────────

test('secretary can filter appointments by status', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $alice = Patient::factory()->create(['name' => 'Alice Wonder']);
    $bob = Patient::factory()->create(['name' => 'Bob Builder']);

    Appointment::create([
        'patient_id' => $alice->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'completed',
        'type' => 'vaccination',
    ]);
    Appointment::create([
        'patient_id' => $bob->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointments.index', ['status' => 'completed']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

test('rch can filter appointments by status', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $alice = Patient::factory()->create(['name' => 'Alice Wonder']);
    $bob = Patient::factory()->create(['name' => 'Bob Builder']);

    Appointment::create([
        'patient_id' => $alice->id,
        'created_by' => $rch->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'completed',
        'type' => 'vaccination',
    ]);
    Appointment::create([
        'patient_id' => $bob->id,
        'created_by' => $rch->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);

    $this->actingAs($rch)
        ->get(route('rch.appointments.index', ['status' => 'completed']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

// ─── Appointments: patient name search ──────────────────

test('secretary can filter appointments by patient name', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $alice = Patient::factory()->create(['name' => 'Alice Wonder']);
    $bob = Patient::factory()->create(['name' => 'Bob Builder']);

    Appointment::create([
        'patient_id' => $alice->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);
    Appointment::create([
        'patient_id' => $bob->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointments.index', ['patient' => 'alice']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

test('rch can filter appointments by patient name', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $alice = Patient::factory()->create(['name' => 'Alice Wonder']);
    $bob = Patient::factory()->create(['name' => 'Bob Builder']);

    Appointment::create([
        'patient_id' => $alice->id,
        'created_by' => $rch->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);
    Appointment::create([
        'patient_id' => $bob->id,
        'created_by' => $rch->id,
        'scheduled_at' => now()->addDay(),
        'status' => 'pending',
        'type' => 'vaccination',
    ]);

    $this->actingAs($rch)
        ->get(route('rch.appointments.index', ['patient' => 'alice']))
        ->assertOk()
        ->assertSee('Alice Wonder')
        ->assertDontSee('Bob Builder');
});

// ─── Appointments: date range ────────────────────────────

test('appointments can be filtered by date range', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $alice = Patient::factory()->create(['name' => 'Alice Wonder']);
    $bob = Patient::factory()->create(['name' => 'Bob Builder']);

    Appointment::create([
        'patient_id' => $alice->id,
        'created_by' => $secretary->id,
        'scheduled_at' => '2026-01-15 10:00:00',
        'status' => 'pending',
        'type' => 'vaccination',
    ]);
    Appointment::create([
        'patient_id' => $bob->id,
        'created_by' => $secretary->id,
        'scheduled_at' => '2026-03-15 10:00:00',
        'status' => 'pending',
        'type' => 'vaccination',
    ]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointments.index', ['date_from' => '2026-02-01']))
        ->assertOk()
        ->assertSee('Bob Builder')
        ->assertDontSee('Alice Wonder');
});

// ─── Change Requests: default + status ───────────────────

function filteringParent(): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);

    return [$user, $patient];
}

function changeRequestFor(User $user, Patient $patient, array $attrs = []): AppointmentChangeRequest
{
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    return AppointmentChangeRequest::create(array_merge([
        'appointment_id' => $appointment->id,
        'requested_by' => $user->id,
        'reason' => 'reschedule_conflict',
        'requested_date' => now()->addDays(10)->toDateString(),
        'status' => 'pending',
    ], $attrs));
}

test('change requests default to pending only', function () {
    [$user, $alice] = filteringParent();
    [$other, $bob] = filteringParent();
    changeRequestFor($user, $alice, ['status' => 'pending']);
    changeRequestFor($other, $bob, ['status' => 'approved']);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index'))
        ->assertOk()
        ->assertSee($alice->name)
        ->assertDontSee($bob->name);
});

test('change requests can be filtered by status', function () {
    [$user, $alice] = filteringParent();
    [$other, $bob] = filteringParent();
    changeRequestFor($user, $alice, ['status' => 'approved']);
    changeRequestFor($other, $bob, ['status' => 'rejected']);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index', ['status' => 'approved']))
        ->assertOk()
        ->assertSee($alice->name)
        ->assertDontSee($bob->name);
});

test('change requests can show all statuses', function () {
    [$user, $alice] = filteringParent();
    [$other, $bob] = filteringParent();
    changeRequestFor($user, $alice, ['status' => 'approved']);
    changeRequestFor($other, $bob, ['status' => 'rejected']);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index', ['status' => 'all']))
        ->assertOk()
        ->assertSee($alice->name)
        ->assertSee($bob->name);
});

test('change requests can be searched by patient name', function () {
    [$user, $alice] = filteringParent();
    [$other, $bob] = filteringParent();
    changeRequestFor($user, $alice, ['status' => 'pending']);
    changeRequestFor($other, $bob, ['status' => 'pending']);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index', ['q' => $alice->name]))
        ->assertOk()
        ->assertSee($alice->name)
        ->assertDontSee($bob->name);
});

test('change requests can be filtered by requested date range', function () {
    [$user, $patient] = filteringParent();
    changeRequestFor($user, $patient, ['requested_date' => '2026-01-10', 'status' => 'pending']);
    changeRequestFor($user, $patient, ['requested_date' => '2026-03-10', 'status' => 'pending']);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index', ['date_from' => '2026-02-01']))
        ->assertOk()
        ->assertSee('10 Mar 2026')
        ->assertDontSee('10 Jan 2026');
});

test('change request pagination keeps active filters in links', function () {
    [$user, $patient] = filteringParent();
    foreach (range(1, 16) as $i) {
        changeRequestFor($user, $patient, ['status' => 'pending']);
    }

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.appointment-requests.index', ['status' => 'all']))
        ->assertOk()
        ->assertSee('page=2')
        ->assertSee('status=all');
});
