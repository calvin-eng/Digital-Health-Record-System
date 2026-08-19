<?php

use App\Models\Appointment;
use App\Models\Child;
use App\Models\Patient;
use App\Models\User;

// ─── Patient category at registration ────────────────────

test('new patients default to antenatal', function () {
    $patient = Patient::factory()->create();

    expect($patient->fresh()->patient_category)->toBe('antenatal');
});

test('secretary can register a postnatal patient with a child in one submit', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $response = $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'postnatal',
            'child_name' => 'Jane Doe Jr',
            'child_dob' => now()->subYear()->format('Y-m-d'),
            'child_gender' => 'female',
        ]);

    $patient = Patient::latest('id')->first();

    $response->assertRedirect(route('secretary.patients.index'));

    expect($patient->patient_category)->toBe('postnatal');
    expect($patient->children()->count())->toBe(1);
    expect($patient->children()->first()->name)->toBe('Jane Doe Jr');
});

test('secretary can update a patient category', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($secretary)
        ->patch(route('secretary.patients.update', $patient), [
            'name' => $patient->name,
            'dob' => $patient->dob->format('Y-m-d'),
            'gender' => $patient->gender,
            'patient_category' => 'postnatal',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect($patient->fresh()->patient_category)->toBe('postnatal');
});

// ─── Auto-transition on first child ──────────────────────

test('creating the first child moves an antenatal patient to postnatal', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    Child::factory()->create(['patient_id' => $patient->id]);

    expect($patient->fresh()->patient_category)->toBe('postnatal');
});

test('subsequent children do not change the category', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    Child::factory()->create(['patient_id' => $patient->id]);
    Child::factory()->create(['patient_id' => $patient->id]);
    Child::factory()->create(['patient_id' => $patient->id]);

    expect($patient->fresh()->patient_category)->toBe('postnatal');
});

test('a patient already marked postnatal stays postnatal when a child is added', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    Child::factory()->create(['patient_id' => $patient->id]);

    expect($patient->fresh()->patient_category)->toBe('postnatal');
});

test('adding a child through the rch store transitions the patient to postnatal', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->post(route('rch.patients.children.store', $patient), [
            'name' => 'John Doe Jr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'male',
        ])
        ->assertRedirect(route('rch.patients.show', $patient));

    expect($patient->fresh()->patient_category)->toBe('postnatal');
});

// ─── Vaccination appointment guard ───────────────────────

test('secretary cannot book a vaccination appointment for a patient without children', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $this->actingAs($secretary)
        ->from(route('secretary.appointments.create'))
        ->post(route('secretary.appointments.store'), [
            'patient_id' => $patient->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'type' => 'vaccination',
        ])
        ->assertSessionHasErrors('type');

    $this->assertSame(0, Appointment::where('patient_id', $patient->id)->count());
});

test('secretary can book a vaccination appointment when the patient has a child', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create();
    Child::factory()->create(['patient_id' => $patient->id]);

    $this->actingAs($secretary)
        ->post(route('secretary.appointments.store'), [
            'patient_id' => $patient->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'type' => 'vaccination',
        ])
        ->assertRedirect(route('secretary.appointments.index'));

    $this->assertSame(1, Appointment::where('patient_id', $patient->id)->count());
});

test('antenatal and postnatal appointments do not require a child record', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create();

    foreach (['antenatal', 'postnatal'] as $type) {
        $this->actingAs($secretary)
            ->post(route('secretary.appointments.store'), [
                'patient_id' => $patient->id,
                'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'type' => $type,
            ])
            ->assertRedirect(route('secretary.appointments.index'));
    }

    $this->assertSame(2, Appointment::where('patient_id', $patient->id)->count());
});

test('updating an appointment to vaccination is blocked for a patient without children', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create();
    $appointment = Appointment::factory()->create([
        'patient_id' => $patient->id,
        'created_by' => $secretary->id,
        'type' => 'antenatal',
    ]);

    $this->actingAs($secretary)
        ->from(route('secretary.appointments.edit', $appointment))
        ->patch(route('secretary.appointments.update', $appointment), [
            'patient_id' => $patient->id,
            'scheduled_at' => $appointment->scheduled_at->format('Y-m-d H:i:s'),
            'type' => 'vaccination',
            'status' => 'pending',
        ])
        ->assertSessionHasErrors('type');

    expect($appointment->fresh()->type)->toBe('antenatal');
});

// ─── Category display ────────────────────────────────────

test('category badge renders on the secretary patient index', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    Patient::factory()->create(['patient_category' => 'antenatal']);
    $postnatal = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index'))
        ->assertOk()
        ->assertSee('Antenatal')
        ->assertSee('Postnatal')
        ->assertSee($postnatal->name);
});

test('category badge renders on the rch patient show page', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($rch)
        ->get(route('rch.patients.show', $patient))
        ->assertOk()
        ->assertSee('Postnatal');
});
