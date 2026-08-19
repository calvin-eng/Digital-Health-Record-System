<?php

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

test('consecutive registrations get unique sequential reg numbers', function () {
    $year = now()->year;
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    foreach (range(1, 10) as $i) {
        $this->actingAs($secretary)
            ->post(route('secretary.patients.store'), [
                'name' => "Quick Patient $i",
                'dob' => '1990-01-15',
                'gender' => 'female',
            ])
            ->assertRedirect(route('secretary.patients.index'));
    }

    $numbers = Patient::where('reg_number', 'like', "RCH-{$year}-%")
        ->orderBy('reg_number')
        ->pluck('reg_number');

    expect($numbers)->toHaveCount(10)
        ->and($numbers->unique())->toHaveCount(10)
        ->and($numbers->map(fn ($n) => (int) substr($n, strlen("RCH-{$year}-")))->all())
        ->toBe(range(1, 10));
});

test('soft-deleted patients leave gaps that never produce duplicate reg numbers', function () {
    $year = now()->year;
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    foreach (range(1, 3) as $i) {
        $this->actingAs($secretary)
            ->post(route('secretary.patients.store'), [
                'name' => "Gap Patient $i",
                'dob' => '1988-06-20',
                'gender' => 'female',
            ]);
    }

    // Soft-delete the middle patient: its reg_number is still held by the unique index.
    Patient::where('reg_number', "RCH-{$year}-0002")->firstOrFail()->delete();

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'After Gap',
            'dob' => '1992-09-01',
            'gender' => 'male',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    $all = Patient::withTrashed()->pluck('reg_number');

    expect($all)->toHaveCount(4);
    expect($all->unique())->toHaveCount(4);
    expect(Patient::where('reg_number', "RCH-{$year}-0004")->exists())->toBeTrue();
});

test('a concurrent registration in the race window is retried instead of erroring', function () {
    $year = now()->year;
    $secretary = User::factory()->create(['role' => 'secretary', 'is_active' => true]);

    Patient::factory()->create(['reg_number' => "RCH-{$year}-0001"]);
    Patient::factory()->create(['reg_number' => "RCH-{$year}-0002"]);

    // Simulate a concurrent request that computes and commits RCH-{year}-0003 between
    // the controller's max-lookup and its INSERT by intercepting the lookup query.
    $intercepted = false;
    DB::listen(function (QueryExecuted $query) use (&$intercepted, $year) {
        if (! $intercepted
            && str_contains($query->sql, 'from "patients"')
            && str_contains($query->sql, 'order by')) {
            $intercepted = true;

            Patient::create([
                'name' => 'Concurrent Insert',
                'dob' => '1992-04-05',
                'gender' => 'male',
                'reg_number' => "RCH-{$year}-0003",
            ]);
        }
    });

    $this->actingAs($secretary)
        ->post(route('secretary.patients.store'), [
            'name' => 'Race Survivor',
            'dob' => '1991-03-20',
            'gender' => 'female',
        ])
        ->assertRedirect(route('secretary.patients.index'));

    expect(Patient::count())->toBe(3);
    expect(Patient::pluck('reg_number')->unique())->toHaveCount(3);
    expect(Patient::where('reg_number', "RCH-{$year}-0003")->exists())->toBeTrue();
});
