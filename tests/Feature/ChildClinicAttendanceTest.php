<?php

use App\Models\Child;
use App\Models\ChildGrowthRecord;
use App\Models\Patient;
use App\Models\User;
use App\Services\ChildHealthSummaryService;

function makeParentWithChild(array $attrs = []): array
{
    $user = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $patient = Patient::factory()->create(['user_id' => $user->id]);
    $child = Child::factory()->create(array_merge(['patient_id' => $patient->id], $attrs));

    return [$user, $patient, $child];
}

function addGrowthVisit(Child $child, int $monthsAgo, ?int $returnMonthsAgo = null): void
{
    ChildGrowthRecord::factory()->create([
        'child_id' => $child->id,
        'visit_date' => now()->subMonths($monthsAgo)->format('Y-m-d'),
        'return_date' => $returnMonthsAgo === null ? null : now()->subMonths($returnMonthsAgo)->format('Y-m-d'),
    ]);
}

function attendanceFor(Child $child): array
{
    $child->load(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords']);

    return app(ChildHealthSummaryService::class)->forChild($child);
}

test('child attendance is gold with full attendance', function () {
    [$user, $patient, $child] = makeParentWithChild();

    addGrowthVisit($child, 3);
    addGrowthVisit($child, 2, 1); // return already honoured by the visit above
    addGrowthVisit($child, 1);

    $summary = attendanceFor($child);

    expect($summary['attendance_tier'])->toBe('gold')
        ->and($summary['attendance_stars'])->toBe(5)
        ->and($summary['attendance_rate'])->toBe(100)
        ->and($summary['attendance_completed'])->toBe(3)
        ->and($summary['attendance_missed'])->toBe(0);
});

test('child attendance treats a passed return date as missed', function () {
    [$user, $patient, $child] = makeParentWithChild();

    // Visit 2 months ago promised a return a month later that never happened.
    addGrowthVisit($child, 2, 1);

    $summary = attendanceFor($child);

    expect($summary['attendance_tier'])->toBe('bronze')
        ->and($summary['attendance_rate'])->toBe(50)
        ->and($summary['attendance_completed'])->toBe(1)
        ->and($summary['attendance_missed'])->toBe(1);
});

test('child attendance excludes a future return date', function () {
    [$user, $patient, $child] = makeParentWithChild();

    // Return date is still upcoming → pending, not missed.
    ChildGrowthRecord::factory()->create([
        'child_id' => $child->id,
        'visit_date' => now()->subWeek()->format('Y-m-d'),
        'return_date' => now()->addWeek()->format('Y-m-d'),
    ]);

    $summary = attendanceFor($child);

    expect($summary['attendance_tier'])->toBe('gold')
        ->and($summary['attendance_rate'])->toBe(100)
        ->and($summary['attendance_missed'])->toBe(0);
});

test('child attendance tiers follow the 90/70 thresholds', function () {
    [$user, $patient, $child] = makeParentWithChild();

    // 4 honoured visits and 1 broken return → 80% → silver.
    addGrowthVisit($child, 4);
    addGrowthVisit($child, 3, 2);
    addGrowthVisit($child, 2);
    addGrowthVisit($child, 1, 1); // broken return

    $summary = attendanceFor($child);

    expect($summary['attendance_tier'])->toBe('silver')
        ->and($summary['attendance_stars'])->toBe(4)
        ->and($summary['attendance_rate'])->toBe(80)
        ->and($summary['attendance_completed'])->toBe(4)
        ->and($summary['attendance_missed'])->toBe(1);
});

test('child with no growth visits is bronze with zero rate', function () {
    [$user, $patient, $child] = makeParentWithChild();

    $summary = attendanceFor($child);

    expect($summary['attendance_tier'])->toBe('bronze')
        ->and($summary['attendance_stars'])->toBe(0)
        ->and($summary['attendance_rate'])->toBe(0)
        ->and($summary['attendance_completed'])->toBe(0)
        ->and($summary['attendance_missed'])->toBe(0);
});

test('health-summary api exposes child clinic attendance', function () {
    [$user, $patient, $child] = makeParentWithChild();

    addGrowthVisit($child, 2);
    addGrowthVisit($child, 1, 1); // broken return → 2 completed, 1 missed, 67% → bronze

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("/api/children/{$child->id}/health-summary")
        ->assertOk()
        ->assertJsonPath('summary.attendance_tier', 'bronze')
        ->assertJsonPath('summary.attendance_stars', 3)
        ->assertJsonPath('summary.attendance_rate', 67)
        ->assertJsonPath('summary.attendance_completed', 2)
        ->assertJsonPath('summary.attendance_missed', 1);
});