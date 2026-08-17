<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile show page translates to English when locale is toggled', function () {
    $user = User::factory()->create(['role' => 'parent']);
    $this->actingAs($user);

    $this->withSession(['locale' => 'sw'])
        ->get('/profile/show')
        ->assertOk()
        ->assertSee('Badilisha Picha ya Wasifu')
        ->assertSee('Pakia')
        ->assertSee('Taarifa za Wasifu')
        ->assertSee('Hifadhi');

    $this->withSession(['locale' => 'en'])
        ->get('/profile/show')
        ->assertOk()
        ->assertSee('My Profile', false)
        ->assertDontSee('Wasifu Wangu')
        ->assertSee('Change Profile Photo')
        ->assertSee('Upload')
        ->assertSee('Profile Information')
        ->assertSee('Name')
        ->assertSee('Email')
        ->assertSee('Phone')
        ->assertSee('Role')
        ->assertSee('Save')
        ->assertDontSee('Badilisha Picha ya Wasifu')
        ->assertDontSee('Pakia')
        ->assertDontSee('Taarifa za Wasifu')
        ->assertDontSee('Hifadhi');
});

test('profile show page switches language via the language route and persists', function () {
    $user = User::factory()->create(['role' => 'parent']);
    $this->actingAs($user);

    $this->post('/language/sw')
        ->assertRedirect();

    $this->assertSame('sw', session('locale'));

    $this->get('/profile/show')
        ->assertOk()
        ->assertSee('Wasifu Wangu')
        ->assertSee('Badilisha Picha ya Wasifu');

    $this->post('/language/en')
        ->assertRedirect();

    $this->assertSame('en', session('locale'));

    $this->get('/profile/show')
        ->assertOk()
        ->assertSee('My Profile', false)
        ->assertDontSee('Wasifu Wangu')
        ->assertSee('Profile Information')
        ->assertDontSee('Taarifa za Wasifu');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('parent can remove their profile picture', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $path = Storage::disk('public')->putFile('avatars', UploadedFile::fake()->image('photo.jpg'));
    $user->update(['avatar' => $path]);

    $response = $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->deleteJson('/api/profile/picture');

    $response->assertOk()
        ->assertJson([
            'avatar_url' => null,
            'message'    => 'Profile picture removed successfully.',
        ]);

    Storage::disk('public')->assertMissing($path);
    $this->assertNull($user->fresh()->avatar);
});

test('removing profile picture when none exists still succeeds', function () {
    $user = User::factory()->create(['avatar' => null]);

    $response = $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->deleteJson('/api/profile/picture');

    $response->assertOk()
        ->assertJson(['avatar_url' => null]);

    $this->assertNull($user->fresh()->avatar);
});

test('unauthenticated request cannot remove a profile picture', function () {
    $this->deleteJson('/api/profile/picture')
        ->assertUnauthorized();
});

test('parent can update their profile name, email, and phone', function () {
    $user = User::factory()->create();

    $response = $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->putJson('/api/profile', [
            'name'  => 'Test User',
            'email' => 'test@example.com',
            'phone' => '255700123456',
        ]);

    $response->assertOk()
        ->assertJson(['message' => 'Profile updated successfully.']);

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertSame('255700123456', $user->phone);
});

test('updating profile rejects invalid email format', function () {
    $user = User::factory()->create();

    $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->putJson('/api/profile', [
            'name'  => 'Test User',
            'email' => 'not-an-email',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

test('updating profile requires name', function () {
    $user = User::factory()->create();

    $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->putJson('/api/profile', [
            'email' => 'test@example.com',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

test('updating profile rejects duplicate email from another user', function () {
    $other = User::factory()->create(['email' => 'taken@example.com']);
    $user  = User::factory()->create();

    $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->putJson('/api/profile', [
            'name'  => 'Test User',
            'email' => 'taken@example.com',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->assertNotNull($other->fresh());
});

test('unauthenticated request cannot update profile', function () {
    $this->putJson('/api/profile', [
        'name'  => 'Test User',
        'email' => 'test@example.com',
    ])->assertUnauthorized();
});

test('parent can change their password with the correct current password', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $response = $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->postJson('/api/profile/change-password', [
            'current_password'      => 'old-password',
            'password'              => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

    $response->assertOk()
        ->assertJson(['message' => 'Password changed successfully.']);

    $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
});

test('changing password requires the correct current password', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->postJson('/api/profile/change-password', [
            'current_password'      => 'wrong-password',
            'password'              => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('current_password');

    $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
});

test('changing password requires password confirmation', function () {
    $user = User::factory()->create(['password' => 'old-password']);

    $this->withHeader('Authorization', 'Bearer '.$user->createToken('test-token')->plainTextToken)
        ->postJson('/api/profile/change-password', [
            'current_password'      => 'old-password',
            'password'              => 'new-secure-password',
            'password_confirmation' => 'does-not-match',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('password');
});

test('unauthenticated request cannot change password', function () {
    $this->postJson('/api/profile/change-password', [
        'current_password'      => 'old-password',
        'password'              => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertUnauthorized();
});
