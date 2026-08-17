<?php

use App\Models\User;

test('admin users index page translates to english when locale is toggled', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $this->actingAs($admin);

    $this->withSession(['locale' => 'sw'])
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Mtumiaji Mpya')
        ->assertSee('Ana Ufikiaji wa Mfumo')
        ->assertSee('Hana Ufikiaji wa Mfumo')
        ->assertSee('Ijiri')
        ->assertSee('Hariri')
        ->assertSee('Zima')
        ->assertSee('Futa')
        ->assertSee('Hai');

    $this->withSession(['locale' => 'en'])
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('New User')
        ->assertSee('Has System Access')
        ->assertSee('No System Access')
        ->assertSee('Impersonate')
        ->assertSee('Edit')
        ->assertSee('Deactivate')
        ->assertSee('Delete')
        ->assertSee('Active')
        ->assertDontSee('Mtumiaji Mpya')
        ->assertDontSee('Hana Ufikiaji wa Mfumo')
        ->assertDontSee('Ijiri')
        ->assertDontSee('Zima');
});

test('admin users create page translates to english when locale is toggled', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($admin);

    $this->withSession(['locale' => 'sw'])
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Unda Mtumiaji');

    $this->withSession(['locale' => 'en'])
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Create User')
        ->assertDontSee('Unda Mtumiaji');
});

test('admin users edit page translates to english when locale is toggled', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $target = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $this->actingAs($admin);

    $this->withSession(['locale' => 'sw'])
        ->get(route('admin.users.edit', $target))
        ->assertOk()
        ->assertSee('Hariri Mtumiaji');

    $this->withSession(['locale' => 'en'])
        ->get(route('admin.users.edit', $target))
        ->assertOk()
        ->assertSee('Edit User')
        ->assertDontSee('Hariri Mtumiaji');
});