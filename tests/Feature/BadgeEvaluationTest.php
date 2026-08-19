<?php

use App\Models\Appointment;
use App\Models\Badge;
use App\Models\Child;
use App\Models\ChildDewormingRecord;
use App\Models\ChildGrowthRecord;
use App\Models\ChildVitaminRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vaccination;
use App\Notifications\BadgeEarned;
use App\Services\BadgeEvaluationService;
use Database\Seeders\BadgeSeeder;
use Illuminate\Support\Facades\Notification;

function seedBadges(): void
{
    (new BadgeSeeder)->run();
}

function makeChildForParent(array $attrs = []): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);
    $child = Child::factory()->create(array_merge(['patient_id' => $patient->id], $attrs));

    return [$user, $patient, $child];
}

test('vaccination_complete badge is awarded once required doses are met', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent(['dob' => now()->subMonths(6)]);

    expect($child->badges)->count()->toBe(0);

    Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'BCG']);
    $child->refresh();

    expect($child->badges->pluck('slug'))->toContain('first-vaccine');
    expect($child->badges->pluck('slug'))->not->toContain('halfway-vaccinated');
});

test('badges are awarded exactly once and are idempotent', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent(['dob' => now()->subMonths(6)]);

    Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'BCG']);
    $badge = Badge::where('slug', 'first-vaccine')->first();

    app(BadgeEvaluationService::class)->evaluateForChild($child);

    $this->assertDatabaseCount('child_badges', 1);
    expect($child->badges->where('id', $badge->id))->toHaveCount(1);
});

test('attendance_streak badge is awarded when required visits are recorded', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent();

    foreach ([1, 2, 3] as $i) {
        ChildGrowthRecord::factory()->create([
            'child_id' => $child->id,
            'visit_date' => now()->subMonths(11)->addDays($i)->format('Y-m-d'),
        ]);
    }

    app(BadgeEvaluationService::class)->evaluateForChild($child);

    expect($child->badges->pluck('slug'))->toContain('attendance-3');
    expect($child->badges->pluck('slug'))->not->toContain('attendance-6');
});

test('attendance_streak ignores visits outside the configured window', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent();

    foreach ([1, 2, 3] as $i) {
        ChildGrowthRecord::factory()->create([
            'child_id' => $child->id,
            'visit_date' => now()->subMonths(18)->addDays($i)->format('Y-m-d'),
        ]);
    }

    app(BadgeEvaluationService::class)->evaluateForChild($child);

    expect($child->badges->pluck('slug'))->not->toContain('attendance-3');
});

test('growth_milestone badge requires child to reach the configured age', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent(['dob' => now()->subMonths(10)]);

    expect($child->badges->pluck('slug'))->not->toContain('one-year-checked');

    $child->update(['dob' => now()->subMonths(13)->toDateString()]);

    app(BadgeEvaluationService::class)->evaluateForChild($child);

    expect($child->badges->pluck('slug'))->toContain('one-year-checked');
});

test('schedule_complete badge is awarded when the full RCH schedule is done and parent is notified', function () {
    Notification::fake();
    seedBadges();
    [$user, $patient, $child] = makeChildForParent(['dob' => now()->subMonths(60)]);

    $vaccines = ['BCG', 'OPV1', 'OPV2', 'OPV3', 'OPV4', 'IPV',
        'DTP-HepB-Hib 1', 'DTP-HepB-Hib 2', 'DTP-HepB-Hib 3',
        'PCV13 1', 'PCV13 2', 'PCV13 3',
        'Rotarix 1', 'Rotarix 2', 'MR 1', 'MR 2'];
    foreach ($vaccines as $v) {
        Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => $v]);
    }
    foreach ([6, 12, 18, 24, 30, 36, 42, 48, 54] as $m) {
        ChildVitaminRecord::factory()->create(['child_id' => $child->id, 'month_milestone' => $m]);
    }
    foreach ([12, 18, 24, 30, 36, 42, 48, 54] as $m) {
        ChildDewormingRecord::factory()->create(['child_id' => $child->id, 'month_milestone' => $m]);
    }

    $newlyAwarded = app(BadgeEvaluationService::class)->evaluateForChild($child);

    expect($newlyAwarded)->toHaveCount(1);
    expect($newlyAwarded[0]->slug)->toBe('rch-schedule-complete');
    expect($child->badges->pluck('slug'))->toContain('rch-schedule-complete');

    Notification::assertSentTo($user, BadgeEarned::class);
});

test('appointment marked completed evaluates badges for the patient children', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent();

    $appointment = Appointment::create([
        'patient_id' => $patient->id,
        'created_by' => $user->id,
        'scheduled_at' => now()->subWeek()->format('Y-m-d H:i:s'),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    foreach ([1, 2, 3] as $i) {
        ChildGrowthRecord::factory()->create([
            'child_id' => $child->id,
            'visit_date' => now()->subMonths(11)->addDays($i)->format('Y-m-d'),
        ]);
    }

    $appointment->update(['status' => 'completed']);

    expect($child->badges->pluck('slug'))->toContain('attendance-3');
});

test('health-summary api returns badges and one-shot newly_awarded_badges', function () {
    seedBadges();
    [$user, $patient, $child] = makeChildForParent(['dob' => now()->subMonths(6)]);
    $child->load(['patient.user']);

    $token = $user->createToken('test-token')->plainTextToken;

    // Badge awarded before the parent opens the app.
    Vaccination::factory()->create(['child_id' => $child->id, 'vaccine_name' => 'BCG']);

    $first = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/children/{$child->id}/health-summary")
        ->assertOk()
        ->assertJsonCount(1, 'badges')
        ->assertJsonCount(1, 'newly_awarded_badges')
        ->assertJsonPath('newly_awarded_badges.0.slug', 'first-vaccine');

    $this->assertDatabaseHas('child_badges', [
        'child_id' => $child->id,
    ]);

    $this->assertDatabaseMissing('child_badges', [
        'child_id' => $child->id,
        'seen_at' => null,
    ]);

    $second = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/children/{$child->id}/health-summary")
        ->assertOk()
        ->assertJsonCount(1, 'badges')
        ->assertJsonCount(0, 'newly_awarded_badges');
});
