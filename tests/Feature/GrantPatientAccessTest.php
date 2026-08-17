<?php

use App\Models\Patient;
use App\Models\User;

test('has_system_access accessor and scopes reflect the user link', function () {
    $linked = Patient::factory()->create();
    $unlinked = Patient::factory()->create(['user_id' => null]);

    expect($linked->has_system_access)->toBeTrue();
    expect($unlinked->has_system_access)->toBeFalse();

    expect(Patient::withAccess()->pluck('id'))->toContain($linked->id);
    expect(Patient::withAccess()->pluck('id'))->not->toContain($unlinked->id);
    expect(Patient::withoutAccess()->pluck('id'))->toContain($unlinked->id);
    expect(Patient::withoutAccess()->pluck('id'))->not->toContain($linked->id);
});

test('no system access tab lists only unlinked patients', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $linked = Patient::factory()->create();
    $unlinked = Patient::factory()->create(['user_id' => null]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'no-access']))
        ->assertOk()
        ->assertSee($unlinked->reg_number)
        ->assertSee(route('admin.users.create', ['patient_id' => $unlinked->id]))
        ->assertDontSee($linked->reg_number);
});

test('grant access page preselects and locks the patient', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => null, 'phone' => '0712345678']);

    $this->actingAs($admin)
        ->get(route('admin.users.create', ['patient_id' => $patient->id]))
        ->assertOk()
        ->assertSee($patient->name)
        ->assertSee($patient->reg_number)
        ->assertSee('This patient is locked and will be linked to this account.')
        ->assertSee('value="0712345678"', false);
});

test('grant access page prefills the patient phone but leaves it editable', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => null, 'phone' => '0712345678']);

    $response = $this->actingAs($admin)
        ->get(route('admin.users.create', ['patient_id' => $patient->id]))
        ->assertOk();

    preg_match('/<input type="text" name="phone"[^>]*>/', $response->getContent(), $matches);

    expect($matches)->toHaveCount(1);
    expect($matches[0])->toContain('value="0712345678"');
    expect($matches[0])->not->toContain('readonly');
});

test('granting access from the no access tab links the patient without duplicating rows', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => null, 'phone' => '0712345678']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'jane doe',
            'email' => 'granted@example.com',
            'role' => 'parent',
            'phone' => $patient->phone,
            'password' => 'password',
            'password_confirmation' => 'password',
            'patient_id' => $patient->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'granted@example.com')->first();

    expect($patient->fresh()->user_id)->toBe($user->id);
    expect(Patient::where('reg_number', $patient->reg_number)->count())->toBe(1);
    expect($user->phone)->toBe('0712345678');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['tab' => 'no-access']))
        ->assertDontSee($patient->reg_number);
});

test('secretary patient index shows the system access badge', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $linked = Patient::factory()->create();
    $unlinked = Patient::factory()->create(['user_id' => null]);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.index'))
        ->assertOk()
        ->assertSee('Has Access')
        ->assertSee('No Access');
});
