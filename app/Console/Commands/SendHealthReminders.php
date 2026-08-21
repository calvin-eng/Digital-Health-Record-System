<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Child;
use App\Models\Vaccination;
use App\Notifications\AppointmentReminder;
use App\Notifications\MilestoneDue;
use App\Notifications\VaccinationDue;
use App\Services\BeemSmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class SendHealthReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send appointment and vaccination due reminders to parents and RCH staff';

    public function __construct(
        private BeemSmsService $beem
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->sendAppointmentReminders();
        $this->sendVaccinationReminders();
        $this->sendMilestoneReminders();
        $this->info('Reminders sent successfully.');
    }

    private function sendAppointmentReminders(): void
    {
        $now = now();

        $appointments = Appointment::with(['patient', 'rchUser'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>=', $now->startOfDay())
            ->where('scheduled_at', '<=', $now->copy()->addDays(3)->endOfDay())
            ->get();

        $smsSent = 0;
        $notificationsSent = 0;

        foreach ($appointments as $appointment) {
            $daysUntil = (int) round(
                ($appointment->scheduled_at->startOfDay()->getTimestamp() - $now->startOfDay()->getTimestamp()) / 86400
            );

            $checkpoint = match ($daysUntil) {
                3 => '3_days',
                1 => '1_day',
                0 => 'same_day',
                default => null,
            };

            if (! $checkpoint || in_array($checkpoint, $appointment->sent_reminders ?? [], true)) {
                continue;
            }

            if ($appointment->patient?->user) {
                $appointment->patient->user->notify(new AppointmentReminder($appointment));
                $notificationsSent++;
            }

            $this->sendAppointmentSms($appointment, $checkpoint);
            $smsSent++;
        }

        $this->info("Appointment reminders: {$smsSent} SMS sent, {$notificationsSent} notifications sent.");
    }

    private function sendAppointmentSms(Appointment $appointment, string $checkpoint): void
    {
        $patient = $appointment->patient;
        $anchor = $this->checkpointAnchor($appointment, $checkpoint);

        if (! empty($patient?->phone)) {
            $this->beem->send($patient->phone, $this->buildPatientReminderMessage($appointment, $anchor));
        }

        if ($checkpoint === '1_day' && ! empty($patient?->next_of_kin_phone)) {
            if (! in_array('kin_creation_fallback', $appointment->sent_reminders ?? [], true)) {
                $this->beem->send($patient->next_of_kin_phone, $this->buildNextOfKinReminderMessage($appointment, $anchor));
            }
        }

        $appointment->sent_reminders = array_values(array_unique(array_merge(
            $appointment->sent_reminders ?? [],
            [$checkpoint]
        )));
        $appointment->save();
    }

    private function buildNextOfKinReminderMessage(Appointment $appointment, string $anchor): string
    {
        $patient = $appointment->patient;

        return sprintf(
            'Habari %s, hii ni kumbusho kutoka DHRS kwa niaba ya %s kuwa miadi ya %s katika %s imepangwa %s. Tafadhali fika dakika 15 mapema ukiwa na kitambulisho au kadi yako ya afya ya kidijitali kwenye programu ya DHRS. Kwa mabadiliko, wasiliana na kliniki au tumia programu ya DHRS.',
            $patient->next_of_kin ?? $patient->next_of_kin_phone,
            $patient->name,
            $this->appointmentTypeLabel($appointment),
            config('clinic.name'),
            $anchor
        );
    }

    private function checkpointAnchor(Appointment $appointment, string $checkpoint): string
    {
        $date = $appointment->scheduled_at->format('d M Y');
        $time = $appointment->scheduled_at->format('H:i');

        return match ($checkpoint) {
            '3_days' => "baada ya siku 3, tarehe {$date} saa {$time}",
            '1_day' => "kesho, tarehe {$date} saa {$time}",
            'same_day' => "leo saa {$time}",
        };
    }

    private function buildPatientReminderMessage(Appointment $appointment, string $anchor): string
    {
        return sprintf(
            'Habari %s, DHRS inakukumbusha kuwa miadi yako ya %s katika %s imepangwa %s. Tafadhali fika dakika 15 mapema ukiwa na kitambulisho au kadi yako ya afya ya kidijitali kwenye programu ya DHRS. Kwa mabadiliko, wasiliana na kliniki au tumia programu ya DHRS.',
            $appointment->patient->name,
            $this->appointmentTypeLabel($appointment),
            config('clinic.name'),
            $anchor
        );
    }

    private function appointmentTypeLabel(Appointment $appointment): string
    {
        return match ($appointment->type) {
            'antenatal' => 'kliniki ya wajawazito',
            'postnatal' => 'kliniki baada ya kujifungua',
            'vaccination' => 'kliniki ya mtoto',
            'consultation' => 'ushauri wa afya',
            default => $appointment->type,
        };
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
            if ($vax->child->patient->phone) {
                $this->beem->send(
                    $vax->child->patient->phone,
                    $vax->child->name.' anapaswa kupata '.$vax->vaccine_name.' tarehe '
                        .$vax->next_due->format('d M Y').'.'
                );
            }
        }

        $this->info("Vaccination reminders: {$vaccinations->count()} sent.");
    }

    private function sendMilestoneReminders(): void
    {
        $categories = [
            [
                'category' => 'vitamin_a',
                'label' => 'Vitamin A',
                'milestones' => Config::get('vitamin-schedule.milestones', []),
                'records' => 'childVitaminRecords',
                'count' => 0,
            ],
            [
                'category' => 'deworming',
                'label' => 'Deworming',
                'milestones' => Config::get('deworming-schedule.milestones', []),
                'records' => 'childDewormingRecords',
                'count' => 0,
            ],
        ];

        $children = Child::with(['patient.user', 'childVitaminRecords', 'childDewormingRecords'])->get();

        foreach ($children as $child) {
            $ageMonths = $child->age_in_months;

            foreach ($categories as &$cat) {
                $completed = $child->{$cat['records']}->pluck('month_milestone')->toArray();
                $pending = array_values(array_filter(
                    $cat['milestones'],
                    fn ($m) => $m <= $ageMonths && ! in_array($m, $completed, true)
                ));

                if (empty($pending)) {
                    continue;
                }

                $next = min($pending);
                $cat['count']++;

                $parentUser = $child->patient->user ?? null;
                if ($parentUser) {
                    $parentUser->notify(new MilestoneDue($child, $cat['category'], $next));
                }

                if ($child->patient->phone) {
                    $dueDate = $child->dob->copy()->addMonths($next);
                    $this->beem->send(
                        $child->patient->phone,
                        $child->name.' anapaswa kupata '
                            .($cat['category'] === 'vitamin_a' ? 'Vitamini A' : 'dawa ya minyoo')
                            .' tarehe '.$dueDate->format('d M Y').'.'
                    );
                }
            }
            unset($cat);
        }

        foreach ($categories as $cat) {
            $this->info("{$cat['label']} reminders: {$cat['count']} sent.");
        }
    }
}
