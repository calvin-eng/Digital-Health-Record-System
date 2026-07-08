<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Vaccination;
use App\Notifications\AppointmentReminder;
use App\Notifications\VaccinationDue;
use App\Services\SmsService;
use Illuminate\Console\Command;

class SendHealthReminders extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Send appointment and vaccination due reminders to parents and RCH staff';

    public function __construct(private SmsService $sms)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->sendAppointmentReminders();
        $this->sendVaccinationReminders();
        $this->info('Reminders sent successfully.');
    }

    private function sendAppointmentReminders(): void
    {
        $appointments = Appointment::with(['patient.user', 'rchUser'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('scheduled_at', [now(), now()->addDay()])
            ->get();

        foreach ($appointments as $appt) {
            if ($appt->patient->user) {
                $appt->patient->user->notify(new AppointmentReminder($appt));
            }
            if ($appt->rchUser) {
                $appt->rchUser->notify(new AppointmentReminder($appt));
            }

            if ($appt->patient->phone) {
                $this->sms->send(
                    $appt->patient->phone,
                    "Reminder: appointment for {$appt->patient->name} on " . $appt->scheduled_at->format('d M Y, H:i')
                );
            }
        }

        $this->info("Appointment reminders: {$appointments->count()} sent.");
    }

    private function sendVaccinationReminders(): void
    {
        $vaccinations = Vaccination::with(['child.patient.user', 'rchUser'])
            ->whereNotNull('next_due')
            ->whereBetween('next_due', [now(), now()->addDays(3)])
            ->get();

        foreach ($vaccinations as $vax) {
            $parentUser = $vax->child->patient->user;
            if ($parentUser) {
                $parentUser->notify(new VaccinationDue($vax));
            }
            if ($vax->rchUser) {
                $vax->rchUser->notify(new VaccinationDue($vax));
            }

            if ($vax->child->patient->phone) {
                $this->sms->send(
                    $vax->child->patient->phone,
                    "{$vax->child->name} is due for {$vax->vaccine_name} on " . $vax->next_due->format('d M Y')
                );
            }
        }

        $this->info("Vaccination reminders: {$vaccinations->count()} sent.");
    }
}