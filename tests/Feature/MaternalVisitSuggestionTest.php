<?php

use App\Models\Appointment;
use App\Models\Child;
use App\Models\MaternalRecord;
use App\Models\MaternalVisitSuggestion;
use App\Models\Patient;
use App\Models\User;
use App\Services\MaternalProgressService;

// ─── Schedule configuration ────────────────────────────

test('maternal schedule defines antenatal checkpoints and postnatal offsets', function () {
    expect(config('maternal-schedule.antenatal.checkpoint_weeks'))->toBe([12, 20, 26, 30, 34, 36, 38, 40]);
    expect(config('maternal-schedule.postnatal.postnatal_offsets_days'))->toBe([1, 3, 7, 42]);
});

// ─── MaternalVisitSuggestion model ─────────────────────

test('a maternal visit suggestion persists and resolves its relations', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $appointment = Appointment::factory()->create(['patient_id' => $patient->id]);

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeeks(2)->toDateString(),
        'reason' => 'Next scheduled ANC contact',
    ])->refresh();

    expect($suggestion->status)->toBe('pending');
    expect($suggestion->visit_type)->toBe('antenatal');
    expect($suggestion->isPending())->toBeTrue();
    expect($suggestion->patient->is($patient))->toBeTrue();
    expect($suggestion->suggestedBy->is($rch))->toBeTrue();
    expect($suggestion->reviewedBy)->toBeNull();
    expect($suggestion->resultingAppointment)->toBeNull();

    $suggestion->update([
        'status' => 'approved',
        'reviewed_by' => $secretary->id,
        'resulting_appointment_id' => $appointment->id,
    ]);

    $fresh = $suggestion->fresh();

    expect($fresh->isApproved())->toBeTrue();
    expect($fresh->reviewedBy->is($secretary))->toBeTrue();
    expect($fresh->resultingAppointment->is($appointment))->toBeTrue();
});

// ─── computeNextVisitDate: antenatal ───────────────────

test('antenatal next visit defaults to the first checkpoint for a new patient', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->addWeeks(12)->toDateString());
});

test('antenatal next visit uses the max gestation week, ignoring stray low entries', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    foreach ([30, 18, 6] as $weeks) {
        MaternalRecord::create([
            'patient_id' => $patient->id,
            'rch_user_id' => $rch->id,
            'visit_date' => now(),
            'visit_type' => 'antenatal',
            'gestation_weeks' => $weeks,
        ]);
    }

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->addWeeks(4)->toDateString());
});

test('antenatal next visit advances to the following checkpoint', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'antenatal',
        'gestation_weeks' => 38,
    ]);

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->addWeeks(2)->toDateString());
});

test('antenatal next visit is null once the checkpoint schedule is exhausted', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'antenatal',
        'gestation_weeks' => 40,
    ]);

    expect(app(MaternalProgressService::class)->computeNextVisitDate($patient))->toBeNull();
});

test('antenatal next visit is null when the patient is past week 40', function () {
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    $rch = User::factory()->create(['role' => 'rch']);

    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'antenatal',
        'gestation_weeks' => 42,
    ]);

    expect(app(MaternalProgressService::class)->computeNextVisitDate($patient))->toBeNull();
});

// ─── computeNextVisitDate: postnatal ───────────────────

test('postnatal next visit is null when the patient has no children', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    expect(app(MaternalProgressService::class)->computeNextVisitDate($patient))->toBeNull();
});

test('postnatal next visit lands on the next offset past today', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);
    Child::factory()->create([
        'patient_id' => $patient->id,
        'dob' => now()->subDays(2)->toDateString(),
    ]);

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->addDay()->toDateString());
});

test('postnatal next visit skips to week six after the early contacts pass', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);
    Child::factory()->create([
        'patient_id' => $patient->id,
        'dob' => now()->subDays(10)->toDateString(),
    ]);

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->subDays(10)->addDays(42)->toDateString());
});

test('postnatal next visit is null after week six has passed', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);
    Child::factory()->create([
        'patient_id' => $patient->id,
        'dob' => now()->subDays(60)->toDateString(),
    ]);

    expect(app(MaternalProgressService::class)->computeNextVisitDate($patient))->toBeNull();
});

test('postnatal next visit anchors to the earliest child dob for twins', function () {
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);
    Child::factory()->create([
        'patient_id' => $patient->id,
        'dob' => now()->subDays(10)->toDateString(),
    ]);
    Child::factory()->create([
        'patient_id' => $patient->id,
        'dob' => now()->subDays(4)->toDateString(),
    ]);

    $next = app(MaternalProgressService::class)->computeNextVisitDate($patient);

    expect($next?->toDateString())->toBe(now()->subDays(10)->addDays(42)->toDateString());
});

// ─── gestation_weeks validation ────────────────────────

test('an antenatal maternal record requires gestation_weeks', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->from(route('rch.patients.records.create', $patient))
        ->post(route('rch.patients.records.store', $patient), [
            'visit_date' => now()->format('Y-m-d'),
            'visit_type' => 'antenatal',
        ])
        ->assertSessionHasErrors('gestation_weeks');

    expect($patient->maternalRecords()->count())->toBe(0);
});

test('an antenatal maternal record accepts gestation_weeks', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->post(route('rch.patients.records.store', $patient), [
            'visit_date' => now()->format('Y-m-d'),
            'visit_type' => 'antenatal',
            'gestation_weeks' => 24,
        ])
        ->assertRedirect(route('rch.patients.show', $patient));

    expect($patient->maternalRecords()->count())->toBe(1);
    expect($patient->maternalRecords()->first()->gestation_weeks)->toBe(24);
});

test('postnatal and general maternal records do not require gestation_weeks', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    foreach (['postnatal', 'general'] as $type) {
        $this->actingAs($rch)
            ->post(route('rch.patients.records.store', $patient), [
                'visit_date' => now()->format('Y-m-d'),
                'visit_type' => $type,
            ])
            ->assertRedirect(route('rch.patients.show', $patient));
    }

    expect($patient->maternalRecords()->count())->toBe(2);
});
