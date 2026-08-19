<?php

use App\Models\Child;
use App\Models\Patient;
use App\Models\User;

// ─── Routes & access ────────────────────────────────────

test('secretary can open the child-create form', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.children.create', $patient))
        ->assertOk()
        ->assertSee('Date of Birth')
        ->assertSee(route('secretary.patients.children.store', $patient), false);
});

test('rch users cannot access the secretary child routes', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $this->actingAs($rch)
        ->get(route('secretary.patients.children.create', $patient))
        ->assertForbidden();

    $this->actingAs($rch)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'Jane Doe Jr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'female',
        ])
        ->assertForbidden();
});

// ─── Inline postnatal registration ──────────────────────

test('postnatal registration creates the patient and child from a single submit', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'postnatal',
            'child_name' => 'Jane Doe Jr',
            'child_dob' => now()->subYear()->format('Y-m-d'),
            'child_gender' => 'female',
            'child_birth_weight_kg' => 3.2,
            'child_notes' => 'Healthy',
        ])
        ->assertRedirect(route('secretary.patients.index'))
        ->assertSessionHas('success', 'Patient registered successfully');

    $patient = Patient::latest('id')->first();

    expect($patient->patient_category)->toBe('postnatal');
    expect($patient->children()->count())->toBe(1);

    $child = $patient->children()->first();
    expect($child->name)->toBe('Jane Doe Jr');
    expect($child->dob->format('Y-m-d'))->toBe(now()->subYear()->format('Y-m-d'));
    expect($child->gender)->toBe('female');
    expect($child->birth_weight_kg)->toBe(3.2);
    expect($child->notes)->toBe('Healthy');
    expect($child->patient_id)->toBe($patient->id);
});

test('postnatal registration without child details is rejected and creates nothing', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'postnatal',
        ])
        ->assertSessionHasErrors(['child_name', 'child_dob', 'child_gender']);

    expect(Patient::count())->toBe(0);
    expect(Child::count())->toBe(0);
});

test('postnatal registration with an invalid child date is rejected and creates nothing', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'postnatal',
            'child_name' => 'Jane Doe Jr',
            'child_dob' => now()->addDay()->format('Y-m-d'),
            'child_gender' => 'female',
        ])
        ->assertSessionHasErrors('child_dob');

    expect(Patient::count())->toBe(0);
    expect(Child::count())->toBe(0);
});

test('antenatal patient registration keeps the existing redirect and creates no child', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'antenatal',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect(Child::count())->toBe(0);
});

test('antenatal registration without an explicit category also keeps the existing redirect and creates no child', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect(Child::count())->toBe(0);
});

test('antenatal registration ignores child fields when they are submitted', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Jane Doe',
            'dob' => now()->subYears(25)->format('Y-m-d'),
            'gender' => 'female',
            'patient_category' => 'antenatal',
            'child_name' => 'Should Not Be Created',
            'child_dob' => now()->subYear()->format('Y-m-d'),
            'child_gender' => 'male',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect(Child::count())->toBe(0);
});

// ─── Secretary child creation ───────────────────────────

test('secretary can add a child to a postnatal patient', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'john doe jr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'male',
        ])
        ->assertRedirect(route('secretary.patients.show', $patient))
        ->assertSessionHas('success', 'Child record added.');

    expect($patient->fresh()->children()->count())->toBe(1);
    expect($patient->fresh()->children()->first()->name)->toBe('John Doe Jr');
});

test('secretary child store validates name, dob and gender as required', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->from(route('secretary.patients.children.create', $patient))
        ->post(route('secretary.patients.children.store', $patient), [])
        ->assertSessionHasErrors(['name', 'dob', 'gender']);
});

test('the child added by a secretary appears on the secretary and rch patient pages', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'Jane Doe Jr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'female',
        ]);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.show', $patient))
        ->assertOk()
        ->assertSee('Jane Doe Jr');

    $this->actingAs($rch)
        ->get(route('rch.patients.show', $patient))
        ->assertOk()
        ->assertSee('Jane Doe Jr');
});

// ─── ChildObserver no-op on already-postnatal patients ──

test('adding a child via the secretary route does not re-fire or change an already-postnatal patient', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'Ana Doe',
            'dob' => now()->subMonths(3)->format('Y-m-d'),
            'gender' => 'female',
        ]);

    $fresh = $patient->fresh();

    expect($fresh->patient_category)->toBe('postnatal');
    expect($fresh->children()->count())->toBe(1);
});

test('a child added by the secretary still triggers the first-child transition when the patient is antenatal', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'Ana Doe',
            'dob' => now()->subMonths(3)->format('Y-m-d'),
            'gender' => 'female',
        ]);

    $fresh = $patient->fresh();

    expect($fresh->patient_category)->toBe('postnatal');
    expect($fresh->children()->count())->toBe(1);
    expect(Child::count())->toBe(1);
});

test('a child added by the secretary is linked to the patient and retrievable through the relation', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.children.store', $patient), [
            'name' => 'Bobby Doe',
            'dob' => now()->subMonths(5)->format('Y-m-d'),
            'gender' => 'male',
        ]);

    expect($patient->fresh()->children()->first()->patient->is($patient))->toBeTrue();
});
