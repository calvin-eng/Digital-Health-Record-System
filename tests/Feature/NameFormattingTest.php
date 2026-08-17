<?php

use App\Models\Child;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// ─── Model-level mutator ─────────────────────────────────

test('patient name is title-cased on save', function () {
    $patient = Patient::factory()->create(['name' => 'jane ann doe']);

    expect($patient->fresh()->name)->toBe('Jane Ann Doe');
});

test('child name is title-cased on save', function () {
    $child = Child::factory()->create(['name' => 'john doe jr']);

    expect($child->fresh()->name)->toBe('John Doe Jr');
});

test('user name is title-cased on save', function () {
    $user = User::factory()->create(['name' => 'mary smith']);

    expect($user->fresh()->name)->toBe('Mary Smith');
});

// ─── Registration points ─────────────────────────────────

test('secretary patient registration title-cases the name', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'jane ann doe',
            'dob' => now()->subYears(30)->format('Y-m-d'),
            'gender' => 'female',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect(Patient::latest('id')->first()->name)->toBe('Jane Ann Doe');
});

test('rch child registration title-cases the name', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $this->actingAs($rch)
        ->post(route('rch.patients.children.store', $patient), [
            'name' => 'john doe jr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'male',
        ])
        ->assertRedirect(route('rch.patients.show', $patient));

    expect($patient->children()->latest('id')->first()->name)->toBe('John Doe Jr');
});

test('admin staff user creation title-cases the name', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'mary smith',
            'email' => 'staff@example.com',
            'role' => 'rch',
            'phone' => '0712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'staff@example.com')->first()->name)->toBe('Mary Smith');
});

test('admin parent user creation title-cases the name', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => null]);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'peter pan',
            'email' => 'parent@example.com',
            'role' => 'parent',
            'phone' => '0712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'patient_id' => $patient->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'parent@example.com')->first();

    expect($user->name)->toBe('Peter Pan');
    expect($patient->fresh()->user_id)->toBe($user->id);
    expect(Patient::where('reg_number', $patient->reg_number)->count())->toBe(1);
});

test('public self registration title-cases the name', function () {
    $this->post('/register', [
        'name' => 'guest user',
        'email' => 'guest@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'guest@example.com')->first()->name)->toBe('Guest User');
});

// ─── Next of kin (Patient) ───────────────────────────────

test('patient next of kin is title-cased on create', function () {
    $patient = Patient::factory()->create(['next_of_kin' => 'jane ann doe']);

    expect($patient->fresh()->next_of_kin)->toBe('Jane Ann Doe');
});

test('patient next of kin is title-cased on update', function () {
    $patient = Patient::factory()->create(['next_of_kin' => 'Jane Ann Doe']);

    $patient->update(['next_of_kin' => 'bob builder jr']);

    expect($patient->fresh()->next_of_kin)->toBe('Bob Builder Jr');
});

test('secretary patient registration title-cases next of kin', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'jane ann doe',
            'dob' => now()->subYears(30)->format('Y-m-d'),
            'gender' => 'female',
            'next_of_kin' => 'john jones',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    $patient = Patient::latest('id')->first();

    expect($patient->name)->toBe('Jane Ann Doe');
    expect($patient->next_of_kin)->toBe('John Jones');
});

test('secretary patient edit flow title-cases next of kin', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['next_of_kin' => 'John Jones']);

    $this->actingAs($secretary)
        ->patch(route('secretary.patients.update', $patient), [
            'name' => 'jane ann doe',
            'dob' => now()->subYears(30)->format('Y-m-d'),
            'gender' => 'female',
            'next_of_kin' => 'mary smith',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect($patient->fresh()->name)->toBe('Jane Ann Doe');
    expect($patient->fresh()->next_of_kin)->toBe('Mary Smith');
});

// ─── Update-path coverage on name fields ─────────────────

test('patient name is title-cased on update', function () {
    $patient = Patient::factory()->create(['name' => 'Jane Ann Doe']);

    $patient->update(['name' => 'bob builder jr']);

    expect($patient->fresh()->name)->toBe('Bob Builder Jr');
});

test('child name is title-cased on update', function () {
    $child = Child::factory()->create(['name' => 'John Doe Jr']);

    $child->update(['name' => 'john doe sr']);

    expect($child->fresh()->name)->toBe('John Doe Sr');
});

test('rch child edit flow title-cases the name', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();
    $child = Child::factory()->create(['patient_id' => $patient->id, 'name' => 'John Doe Jr']);

    $this->actingAs($rch)
        ->patch(route('rch.patients.children.update', [$patient, $child]), [
            'name' => 'john doe sr',
            'dob' => now()->subYear()->format('Y-m-d'),
            'gender' => 'male',
        ])
        ->assertRedirect(route('rch.patients.show', $patient));

    expect($child->fresh()->name)->toBe('John Doe Sr');
});

test('admin user edit flow title-cases the name', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $staff = User::factory()->create(['role' => 'rch', 'name' => 'Mary Smith']);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $staff), [
            'name' => 'mary smith jr',
            'email' => $staff->email,
            'role' => 'rch',
            'phone' => '0712345678',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($staff->fresh()->name)->toBe('Mary Smith Jr');
});

// ─── Existing stored names & search ──────────────────────

test('existing stored names are unchanged on read until the name is next written', function () {
    $id = DB::table('patients')->insertGetId([
        'name' => 'oLD stored name',
        'reg_number' => 'RCH-TEST-0001',
        'dob' => now()->subYears(30)->format('Y-m-d'),
        'gender' => 'female',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Patient::find($id)->name)->toBe('oLD stored name');

    $patient = Patient::find($id);
    $patient->update(['name' => 'oLD stored name']);

    expect($patient->fresh()->name)->toBe('Old Stored Name');
});

test('case-insensitive name search still works', function () {
    Patient::factory()->create(['name' => 'Jane Ann Doe']);

    expect(Patient::where('name', 'like', '%jane%')->count())->toBe(1);
    expect(Patient::where('name', 'like', '%JANE%')->count())->toBe(1);
    expect(Patient::where('name', 'like', '%ann doe%')->count())->toBe(1);
});
