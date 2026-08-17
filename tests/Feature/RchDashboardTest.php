<?php

use App\Models\Appointment;
use App\Models\Child;
use App\Models\MaternalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vaccination;

// ─── RCH dashboard KPIs ────────────────────────────────

test('rch dashboard shows aggregate KPIs', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    Patient::factory()->count(3)->create();
    Child::factory()->count(2)->create();

    $antenatalPatient = Patient::factory()->create();
    MaternalRecord::create([
        'patient_id'    => $antenatalPatient->id,
        'rch_user_id'   => $rch->id,
        'visit_date'    => now()->format('Y-m-d'),
        'gestation_weeks' => 24,
        'visit_type'    => 'antenatal',
    ]);

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Total Patients',
            'Today\'s Appointments',
            'Active Maternal Cases',
            'Children Registered',
        ]);
});

test('rch dashboard kpi numbers reflect the data', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    Patient::factory()->count(3)->create();
    Child::factory()->count(2)->create();

    $antenatalPatient = Patient::factory()->create();
    MaternalRecord::create([
        'patient_id'    => $antenatalPatient->id,
        'rch_user_id'   => $rch->id,
        'visit_date'    => now()->format('Y-m-d'),
        'gestation_weeks' => 24,
        'visit_type'    => 'antenatal',
    ]);

    $response = $this->actingAs($rch)->get(route('rch.dashboard'))->assertOk();

    $data = $response->viewData();
    $this->assertEquals(6, $data['totalPatients']);
    $this->assertEquals(1, $data['activeMaternalCases']);
    $this->assertEquals(2, $data['childrenRegistered']);
});

test('rch dashboard warns when there are no appointments today', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSee('No appointments today.');
});

test('rch dashboard lists todays appointments', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    Appointment::create([
        'patient_id'    => $patient->id,
        'created_by'    => $rch->id,
        'rch_user_id'   => $rch->id,
        'scheduled_at'  => now()->format('Y-m-d H:i:s'),
        'status'        => 'pending',
        'type'          => 'general',
    ]);

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSee($patient->name);
});

test('rch dashboard lists overdue vaccinations and missed appointments as alerts', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();
    $child = Child::factory()->create(['patient_id' => $patient->id]);

    Vaccination::create([
        'child_id'     => $child->id,
        'rch_user_id'  => $rch->id,
        'vaccine_name' => 'MR 2',
        'date_given'   => now()->subMonths(6)->format('Y-m-d'),
        'next_due'     => now()->subDays(5)->format('Y-m-d'),
    ]);

    Appointment::create([
        'patient_id'    => $patient->id,
        'created_by'    => $rch->id,
        'rch_user_id'   => $rch->id,
        'scheduled_at'  => now()->subDays(2)->format('Y-m-d H:i:s'),
        'status'        => 'confirmed',
        'type'          => 'general',
    ]);

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSee('Overdue Vaccinations')
        ->assertSee('Missed Appointments')
        ->assertSee($patient->name);
});

test('rch dashboard shows no alerts message when nothing is overdue', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSee('No alerts right now.');
});

test('rch dashboard shows recent patients', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $this->actingAs($rch)
        ->get(route('rch.dashboard'))
        ->assertOk()
        ->assertSee($patient->name);
});