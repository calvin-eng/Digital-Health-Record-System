<?php

use App\Models\Appointment;
use App\Models\MaternalRecord;
use App\Models\MaternalVisitSuggestion;
use App\Models\Patient;
use App\Models\User;

function makeParentPatient(array $patientAttrs = []): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(array_merge(['user_id' => $user->id, 'patient_category' => 'antenatal'], $patientAttrs));

    return [$user, $patient];
}

function parentToken(User $user): string
{
    return $user->createToken('test-token')->plainTextToken;
}

function maternalVisit(Patient $patient, User $rch, int $gestationWeeks): MaternalRecord
{
    return MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now()->subWeeks(5),
        'visit_type' => $patient->patient_category,
        'gestation_weeks' => $gestationWeeks,
    ]);
}

test('the patient payload includes the maternal care category', function () {
    [$user, $patient] = makeParentPatient(['patient_category' => 'postnatal']);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient')
        ->assertOk()
        ->assertJsonPath('patient_category', 'postnatal');
});

test('maternal progress reports visits against the recommended count', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);

    maternalVisit($patient, $rch, 20);
    maternalVisit($patient, $rch, 26);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJson([
            'category' => 'antenatal',
            'visits_completed' => 2,
            'visits_recommended' => 8,
            'is_complete' => false,
        ]);
});

test('maternal progress returns a schedule estimate when no appointment exists', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);

    maternalVisit($patient, $rch, 30);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJson([
            'next_visit' => [
                'date' => now()->addWeeks(4)->toDateString(),
                'is_confirmed' => false,
                'appointment_id' => null,
            ],
        ]);
});

test('maternal progress prefers a confirmed appointment over the schedule estimate', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);
    $secretary = User::factory()->create(['role' => 'secretary']);

    maternalVisit($patient, $rch, 26);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        'status' => 'pending',
        'type' => 'antenatal',
    ]);

    MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addDays(3)->toDateString(),
        'status' => 'approved',
        'resulting_appointment_id' => $appointment->id,
    ]);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJson([
            'next_visit' => [
                'date' => now()->addDays(3)->toDateString(),
                'is_confirmed' => true,
                'appointment_id' => $appointment->id,
            ],
        ]);
});

test('maternal progress ignores a confirmed appointment that has already passed', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);
    $secretary = User::factory()->create(['role' => 'secretary']);

    maternalVisit($patient, $rch, 26);

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'created_by' => $secretary->id,
        'scheduled_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'status' => 'pending',
        'type' => 'antenatal',
    ]);

    MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->subDay()->toDateString(),
        'status' => 'approved',
        'resulting_appointment_id' => $appointment->id,
    ]);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJson([
            'next_visit' => [
                'date' => now()->addWeeks(4)->toDateString(),
                'is_confirmed' => false,
                'appointment_id' => null,
            ],
        ]);
});

test('maternal progress ignores approved suggestions without a resulting appointment', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);

    maternalVisit($patient, $rch, 20);

    MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'approved',
    ]);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJsonPath('next_visit.is_confirmed', false);
});

test('maternal progress has no next visit when the schedule is exhausted', function () {
    [$user, $patient] = makeParentPatient();
    $rch = User::factory()->create(['role' => 'rch']);

    maternalVisit($patient, $rch, 40);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJsonPath('next_visit', null);
});

test('postnatal progress needs a child anchor to estimate the next visit', function () {
    [$user, $patient] = makeParentPatient(['patient_category' => 'postnatal']);

    $this->withHeader('Authorization', 'Bearer '.parentToken($user))
        ->getJson('/api/patient/maternal-progress')
        ->assertOk()
        ->assertJson([
            'category' => 'postnatal',
            'visits_completed' => 0,
            'visits_recommended' => 4,
            'next_visit' => null,
        ]);
});

test('maternal progress is forbidden for non-parent roles', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);

    $this->withHeader('Authorization', 'Bearer '.parentToken($rch))
        ->getJson('/api/patient/maternal-progress')
        ->assertForbidden();
});
