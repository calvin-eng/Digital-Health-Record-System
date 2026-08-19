<?php

use App\Models\Appointment;
use App\Models\MaternalRecord;
use App\Models\MaternalVisitSuggestion;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\MaternalVisitSuggested;
use App\Notifications\MaternalVisitSuggestionOutcome;
use Illuminate\Support\Facades\Notification;

// ─── RCH suggest ────────────────────────────────────────

test('an rch user can suggest a next visit for a patient', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->post(route('rch.patients.maternal-visit-suggestions.store', $patient), [
            'visit_type' => 'antenatal',
            'suggested_date' => now()->addWeeks(2)->format('Y-m-d'),
            'reason' => 'Next scheduled ANC contact',
        ])
        ->assertRedirect(route('rch.patients.show', $patient))
        ->assertSessionHas('success');

    $suggestion = MaternalVisitSuggestion::latest('id')->first();

    expect($suggestion)->not->toBeNull();
    expect($suggestion->patient_id)->toBe($patient->id);
    expect($suggestion->suggested_by)->toBe($rch->id);
    expect($suggestion->visit_type)->toBe('antenatal');
    expect($suggestion->suggested_date->toDateString())->toBe(now()->addWeeks(2)->format('Y-m-d'));
    expect($suggestion->reason)->toBe('Next scheduled ANC contact');
    expect($suggestion->status)->toBe('pending');
});

test('creating a suggestion notifies all active secretaries', function () {
    Notification::fake();

    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $secretaryA = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $secretaryB = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $inactiveSecretary = User::factory()->create(['role' => 'secretary', 'is_active' => false]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($rch)
        ->post(route('rch.patients.maternal-visit-suggestions.store', $patient), [
            'visit_type' => 'postnatal',
            'suggested_date' => now()->addWeek()->format('Y-m-d'),
        ]);

    $suggestion = MaternalVisitSuggestion::latest('id')->first();

    Notification::assertSentTo($secretaryA, MaternalVisitSuggested::class, fn ($notification) => $notification->suggestion->id === $suggestion->id);
    Notification::assertSentTo($secretaryB, MaternalVisitSuggested::class);
    Notification::assertNotSentTo($inactiveSecretary, MaternalVisitSuggested::class);
});

test('suggestion store validates the visit type and date', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $this->actingAs($rch)
        ->from(route('rch.patients.show', $patient))
        ->post(route('rch.patients.maternal-visit-suggestions.store', $patient), [
            'visit_type' => 'general',
            'suggested_date' => now()->subDay()->format('Y-m-d'),
        ])
        ->assertSessionHasErrors(['visit_type', 'suggested_date']);

    expect(MaternalVisitSuggestion::count())->toBe(0);
});

test('a secretary cannot create suggestions and an rch cannot open the secretary list', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $this->actingAs($secretary)
        ->post(route('rch.patients.maternal-visit-suggestions.store', $patient), [
            'visit_type' => 'antenatal',
            'suggested_date' => now()->addWeek()->format('Y-m-d'),
        ])
        ->assertForbidden();

    $this->actingAs($rch)
        ->get(route('secretary.visit-suggestions.index'))
        ->assertForbidden();
});

test('the rch patient show page prefills the computed next visit date', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);
    MaternalRecord::create([
        'patient_id' => $patient->id,
        'rch_user_id' => $rch->id,
        'visit_date' => now(),
        'visit_type' => 'antenatal',
        'gestation_weeks' => 24,
    ]);

    $this->actingAs($rch)
        ->get(route('rch.patients.show', $patient))
        ->assertOk()
        ->assertSee(now()->addWeeks(2)->format('Y-m-d'))
        ->assertSee('Suggest Next Visit')
        ->assertDontSee('No automatic date available');
});

test('the rch patient show page hints when no automatic date is available', function () {
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'postnatal']);

    $this->actingAs($rch)
        ->get(route('rch.patients.show', $patient))
        ->assertOk()
        ->assertSee('Suggest Next Visit')
        ->assertSee('No automatic date available');
});

// ─── Secretary review ──────────────────────────────────

test('the secretary index lists pending suggestions by default', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $pendingPatient = Patient::factory()->create(['name' => 'Pending Mom']);
    $approvedPatient = Patient::factory()->create(['name' => 'Approved Mom']);

    MaternalVisitSuggestion::create([
        'patient_id' => $pendingPatient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'pending',
    ]);
    MaternalVisitSuggestion::create([
        'patient_id' => $approvedPatient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'postnatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'approved',
    ]);

    $this->actingAs($secretary)
        ->get(route('secretary.visit-suggestions.index'))
        ->assertOk()
        ->assertSee('Pending Mom')
        ->assertSee($rch->name)
        ->assertDontSee('Approved Mom');
});

test('the secretary can filter suggestions by status', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $pendingPatient = Patient::factory()->create(['name' => 'Pending Mom']);
    $approvedPatient = Patient::factory()->create(['name' => 'Approved Mom']);

    MaternalVisitSuggestion::create([
        'patient_id' => $pendingPatient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'pending',
    ]);
    MaternalVisitSuggestion::create([
        'patient_id' => $approvedPatient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'postnatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'approved',
    ]);

    $this->actingAs($secretary)
        ->get(route('secretary.visit-suggestions.index', ['status' => 'approved']))
        ->assertOk()
        ->assertSee('Approved Mom')
        ->assertDontSee('Pending Mom');
});

test('secretary approval creates an appointment with the suggestion type and date', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['patient_category' => 'antenatal']);

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addDays(3)->toDateString(),
        'reason' => 'Next scheduled ANC contact',
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.approve', $suggestion), [
            'scheduled_at' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect(route('secretary.visit-suggestions.index'));

    $appointment = Appointment::latest('id')->first();

    expect($appointment)->not->toBeNull();
    expect($appointment->patient_id)->toBe($patient->id);
    expect($appointment->type)->toBe('antenatal');
    expect($appointment->status)->toBe('pending');
    expect($appointment->created_by)->toBe($secretary->id);
    expect($appointment->scheduled_at->format('Y-m-d H:i'))->toBe(now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i'));
    expect($appointment->notes)->toContain('Next scheduled ANC contact');

    $fresh = $suggestion->fresh();
    expect($fresh->status)->toBe('approved');
    expect($fresh->reviewed_by)->toBe($secretary->id);
    expect($fresh->resulting_appointment_id)->toBe($appointment->id);
});

test('approval notifies the suggesting rch', function () {
    Notification::fake();

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.approve', $suggestion), [
            'scheduled_at' => now()->addWeek()->setTime(9, 0)->format('Y-m-d H:i:s'),
        ]);

    Notification::assertSentTo(
        $rch,
        MaternalVisitSuggestionOutcome::class,
        fn ($notification) => $notification->approved === true
    );
});

test('rejecting a suggestion does not create an appointment', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'postnatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.reject', $suggestion))
        ->assertRedirect(route('secretary.visit-suggestions.index'));

    expect(Appointment::count())->toBe(0);

    $fresh = $suggestion->fresh();
    expect($fresh->status)->toBe('rejected');
    expect($fresh->reviewed_by)->toBe($secretary->id);
    expect($fresh->resulting_appointment_id)->toBeNull();
});

test('approve or reject on an already-actioned suggestion returns 409', function () {
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create();

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addWeek()->toDateString(),
        'status' => 'approved',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.approve', $suggestion), [
            'scheduled_at' => now()->addWeek()->format('Y-m-d H:i:s'),
        ])
        ->assertStatus(409);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.reject', $suggestion))
        ->assertStatus(409);
});

// ─── SMS pipeline flow-through ─────────────────────────

test('an approved suggestion creates an appointment that flows into the reminder pipeline', function () {
    config()->set('services.beem.api_key', null);
    config()->set('services.beem.secret_key', null);

    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);
    $rch = User::factory()->create(['role' => 'rch', 'is_active' => true]);
    $patient = Patient::factory()->create(['phone' => '0712 345 678']);

    $suggestion = MaternalVisitSuggestion::create([
        'patient_id' => $patient->id,
        'suggested_by' => $rch->id,
        'visit_type' => 'antenatal',
        'suggested_date' => now()->addDays(3)->toDateString(),
        'status' => 'pending',
    ]);

    $this->actingAs($secretary)
        ->post(route('secretary.visit-suggestions.approve', $suggestion), [
            'scheduled_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect(route('secretary.visit-suggestions.index'));

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseHas('sms_logs', [
        'to_phone' => '255712345678',
        'status' => 'sent',
        'provider' => 'beem_simulated',
    ]);
});
