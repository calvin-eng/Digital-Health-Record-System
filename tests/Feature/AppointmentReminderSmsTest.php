<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    // Force the simulated path unless a test deliberately configures real-looking
    // credentials (see the failed-send tests below). Without this, the suite
    // would hit the live Beem API whenever .env has credentials populated.
    config()->set('services.beem.api_key', null);
    config()->set('services.beem.secret_key', null);
});

function makeReminderPatient(array $attrs = []): Patient
{
    return Patient::factory()->create(array_merge([
        'phone' => '0712 345 678',
        'next_of_kin' => 'Jane Kin',
        'next_of_kin_phone' => '0755 000 111',
    ], $attrs));
}

test('sends a 3-day appointment reminder SMS to the patient', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(3)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseHas('sms_logs', [
        'to_phone' => '255712345678',
        'status' => 'sent',
        'provider' => 'beem_simulated',
    ]);

    $log = SmsLog::where('to_phone', '255712345678')->first();
    expect($log->message)
        ->toContain('Dear '.$patient->name)
        ->toContain('vaccination appointment (vaccination)')
        ->toContain('DHRS')
        ->toContain('in 3 days, on '.now()->addDays(3)->format('d M Y').' at 10:00')
        ->toContain('Please arrive 15 minutes early with your health card.');

    expect($log->message)->not->toContain('on behalf of');
});

test('sends a 1-day reminder to the patient and, with a next of kin phone, the next of kin', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(1)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'antenatal',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 2);

    $patientLog = SmsLog::where('to_phone', '255712345678')->first();
    $kinLog = SmsLog::where('to_phone', '255755000111')->first();

    expect($patientLog->message)->toContain('tomorrow, '.now()->addDays(1)->format('d M Y').' at 10:00');
    expect($kinLog->message)
        ->toContain('Dear Jane Kin')
        ->toContain('on behalf of '.$patient->name)
        ->toContain('antenatal appointment (antenatal)')
        ->toContain('tomorrow');
});

test('sends a same-day reminder mentioning today', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addHours(3)->setMinutes(0)->setSeconds(0),
        'status' => 'confirmed',
        'type' => 'postnatal',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $log = SmsLog::first();
    expect($log->message)
        ->toContain('is scheduled today at')
        ->not->toContain('tomorrow');
});

test('uses appointment notes as the reason for consultation reminders', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(3)->setTime(9, 30),
        'status' => 'confirmed',
        'type' => 'consultation',
        'notes' => 'persistent headache',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    expect(SmsLog::first()->message)
        ->toContain('consultation appointment (persistent headache)');
});

test('does not resend an already-sent checkpoint when the command runs again', function () {
    $patient = makeReminderPatient();

    $appointment = Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(3)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();
    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 1);
    expect($appointment->fresh()->sent_reminders)->toBe(['3_days']);
});

test('does not send reminders for appointments that are not at a checkpoint', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(2)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 0);
});

test('does not remind cancelled or completed appointments', function () {
    $patient = makeReminderPatient();

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(1)->setTime(10, 0),
        'status' => 'cancelled',
        'type' => 'vaccination',
    ]);
    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(1)->setTime(10, 0),
        'status' => 'completed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 0);
});

test('skips the next of kin silently when no next of kin phone is set on the 1-day checkpoint', function () {
    $patient = makeReminderPatient(['next_of_kin_phone' => null]);

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(1)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 1);
    $this->assertDatabaseHas('sms_logs', ['to_phone' => '255712345678']);
});

test('failed Beem sends are logged and do not break the rest of the run', function () {
    Http::fake([
        'apisms.beem.africa/*' => Http::response(['message' => 'backend error'], 500),
    ]);

    config()->set('services.beem.api_key', 'fake-key');
    config()->set('services.beem.secret_key', 'fake-secret');

    $patientA = makeReminderPatient(['phone' => '0711111111']);
    $patientB = makeReminderPatient(['phone' => '0722222222']);

    Appointment::factory()->create([
        'patient_id' => $patientA->id,
        'scheduled_at' => now()->addDays(3)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    Appointment::factory()->create([
        'patient_id' => $patientB->id,
        'scheduled_at' => now()->addDays(1)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 3);
    $this->assertSame(3, SmsLog::where('status', 'failed')->count());
    $this->assertSame(3, SmsLog::whereNotNull('response')->count());

    Http::assertSent(fn ($request) => str_contains($request->url(), 'apisms.beem.africa/v1/send'));

    expect(Appointment::where('patient_id', $patientA->id)->first()->fresh()->sent_reminders)->toBe(['3_days']);
    expect(Appointment::where('patient_id', $patientB->id)->first()->fresh()->sent_reminders)->toBe(['1_day']);
});

test('a failed checkpoint is not retried on the next run', function () {
    Http::fake([
        'apisms.beem.africa/*' => Http::response(['message' => 'backend error'], 500),
    ]);

    config()->set('services.beem.api_key', 'fake-key');
    config()->set('services.beem.secret_key', 'fake-secret');

    $patient = makeReminderPatient(['phone' => '0711111111']);

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'scheduled_at' => now()->addDays(3)->setTime(10, 0),
        'status' => 'confirmed',
        'type' => 'vaccination',
    ]);

    $this->artisan('reminders:send')->assertSuccessful();
    $this->artisan('reminders:send')->assertSuccessful();

    $this->assertDatabaseCount('sms_logs', 1);
});
