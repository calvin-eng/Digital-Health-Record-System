<?php

use App\Models\Child;
use App\Models\ChildVitaminRecord;
use App\Models\User;
use App\Models\Vaccination;

test('secretary sees due vaccination, vitamin and deworming items on the clinic-due page', function () {
    $child = Child::factory()->create([
        'dob' => now()->subMonths(24)->toDateString(),
    ]);

    Vaccination::factory()->create([
        'child_id' => $child->id,
        'vaccine_name' => 'OPV 1',
        'date_given' => now()->subMonths(2)->toDateString(),
        'next_due' => now()->subDays(7)->toDateString(),
    ]);

    Vaccination::factory()->create([
        'child_id' => $child->id,
        'vaccine_name' => 'MR 1',
        'date_given' => now()->subDays(60)->toDateString(),
        'next_due' => now()->addDays(10)->toDateString(),
    ]);

    ChildVitaminRecord::factory()->create([
        'child_id' => $child->id,
        'month_milestone' => 6,
        'given_date' => now()->subMonths(17)->toDateString(),
    ]);

    ChildVitaminRecord::factory()->create([
        'child_id' => $child->id,
        'month_milestone' => 12,
        'given_date' => now()->subMonths(11)->toDateString(),
    ]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index'))
        ->assertOk()
        ->assertSee($child->name)
        ->assertSee($child->patient->name)
        ->assertSee('OPV')
        ->assertSee('MR')
        ->assertSee('Vitamin A')
        ->assertSee('Deworming')
        ->assertSee('Overdue')
        ->assertSee('Due');
});

test('clinic-due page marks remaining milestones and overdue doses correctly', function () {
    $child = Child::factory()->create([
        'dob' => now()->subMonths(24)->toDateString(),
    ]);

    Vaccination::factory()->create([
        'child_id' => $child->id,
        'vaccine_name' => 'OPV 1',
        'date_given' => now()->subMonths(2)->toDateString(),
        'next_due' => now()->subDays(7)->toDateString(),
    ]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index'))
        ->assertOk()
        ->assertSee('Dose 1 of 4')
        ->assertSee('18 mo milestone')
        ->assertSee('24 mo milestone');
});

test('secretary can filter the clinic-due list by status', function () {
    Child::factory()->create(['dob' => now()->subMonths(24)->toDateString()]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index', ['status' => 'due']))
        ->assertOk()
        ->assertSee('24 mo milestone')
        ->assertDontSee('18 mo milestone');

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index', ['status' => 'overdue']))
        ->assertOk()
        ->assertSee('18 mo milestone');
});

test('only vaccination items offer a quick book appointment link', function () {
    $child = Child::factory()->create([
        'dob' => now()->subMonths(24)->toDateString(),
    ]);

    Vaccination::factory()->create([
        'child_id' => $child->id,
        'vaccine_name' => 'OPV 1',
        'date_given' => now()->subMonths(2)->toDateString(),
        'next_due' => now()->subDays(7)->toDateString(),
    ]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $response = $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index'))
        ->assertOk()
        ->assertSee('Book Appointment');

    $response->assertSee('/secretary/appointments/create', false);

    $this->assertSame(1, substr_count($response->getContent(), '/secretary/appointments/create'));
});

test('secretary dashboard shows the children due for clinic teaser', function () {
    $child = Child::factory()->create([
        'dob' => now()->subMonths(24)->toDateString(),
    ]);

    Vaccination::factory()->create([
        'child_id' => $child->id,
        'vaccine_name' => 'OPV 1',
        'date_given' => now()->subMonths(2)->toDateString(),
        'next_due' => now()->subDays(7)->toDateString(),
    ]);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.dashboard'))
        ->assertOk()
        ->assertSee('Children Due for Clinic')
        ->assertSee('6 Overdue', false);
});

test('clinic-due page shows an empty state when nothing is due', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    $this->actingAs($secretary)
        ->get(route('secretary.clinic-due.index'))
        ->assertOk()
        ->assertSee('No children due for clinic.');
});
