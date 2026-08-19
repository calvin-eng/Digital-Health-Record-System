<?php

use App\Models\MaternalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Services\MaternalProgressService;

test('maternal schedule recommends 8 antenatal and 4 postnatal visits', function () {
    expect(config('maternal-schedule.antenatal.recommended_visits'))->toBe(8);
    expect(config('maternal-schedule.postnatal.recommended_visits'))->toBe(4);
});

test('antenatal progress starts at 0 of 8 visits', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $progress = app(MaternalProgressService::class)->forPatient($patient);

    expect($progress)->toMatchArray([
        'category' => 'antenatal',
        'visits_completed' => 0,
        'visits_recommended' => 8,
        'is_complete' => false,
    ]);
});

test('antenatal progress completes after 8 antenatal visits', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    $checkpointWeeks = config('maternal-schedule.antenatal.checkpoint_weeks');

    foreach (range(1, 8) as $i) {
        MaternalRecord::create([
            'patient_id' => $patient->id,
            'rch_user_id' => $rch->id,
            'visit_date' => now()->subWeeks(9 - $i),
            'visit_type' => 'antenatal',
            'gestation_weeks' => $checkpointWeeks[$i - 1],
        ]);
    }

    $progress = app(MaternalProgressService::class)->forPatient($patient);

    expect($progress)->toMatchArray([
        'category' => 'antenatal',
        'visits_completed' => 8,
        'visits_recommended' => 8,
        'is_complete' => true,
    ]);
});

test('postnatal visits do not count towards antenatal progress', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'postnatal',
    ]);
    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'general',
    ]);

    $progress = app(MaternalProgressService::class)->forPatient($patient);

    expect($progress['visits_completed'])->toBe(0);
});

test('postnatal progress counts postnatal visits against the postnatal target', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    foreach (range(1, 3) as $i) {
        MaternalRecord::create([
            'patient_id' => $patient->id,
            'rch_user_id' => $rch->id,
            'visit_date' => now()->subWeeks(4 - $i),
            'visit_type' => 'postnatal',
        ]);
    }

    $progress = app(MaternalProgressService::class)->forPatient($patient);

    expect($progress)->toMatchArray([
        'category' => 'postnatal',
        'visits_completed' => 3,
        'visits_recommended' => 4,
        'is_complete' => false,
    ]);
});

test('maternal visit progress renders on the rch patient show page', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->get(route('rch.patients.show', $patient))
        ->assertOk()
        ->assertSee('0 of 8 recommended Antenatal visits');
});

test('maternal visit progress panel is not shown on the secretary patient show page', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($secretary)
        ->get(route('secretary.patients.show', $patient))
        ->assertOk()
        ->assertDontSee('Maternal Visits');
});
