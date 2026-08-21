<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\AppointmentRequest;
use App\Models\SmsLog;
use App\Notifications\AppointmentCreated;
use App\Notifications\MaternalCareCompleted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BeemSmsService
{
    private const API_URL = 'https://apisms.beem.africa/v1/send';

    /**
     * Send a single SMS through Beem's API using the configured sender ID.
     *
     * Every attempt is recorded in sms_logs (success and failure). When the
     * Beem credentials are missing the call is simulated: nothing is sent, but
     * a 'sent' row is still logged so the flow can be exercised offline.
     *
     * Never throws - failures are logged and returned as false so a single bad
     * send cannot break a longer batch job.
     */
    public function send(string $phone, string $message): bool
    {
        $toPhone = $this->normalizePhone($phone);

        if ($toPhone === '') {
            Log::warning('[BEEM SMS] Empty or invalid phone number, skipping.', ['phone' => $phone]);

            return false;
        }

        $apiKey = config('services.beem.api_key');
        $secretKey = config('services.beem.secret_key');

        if (empty($apiKey) || empty($secretKey)) {
            Log::info("[BEEM SMS] Credentials not configured; simulated send to {$toPhone}: {$message}");

            SmsLog::create([
                'to_phone' => $toPhone,
                'message' => $message,
                'status' => 'sent',
                'provider' => 'beem_simulated',
                'response' => 'Simulated send (credentials not configured).',
            ]);

            return true;
        }

        try {
            $response = Http::withBasicAuth($apiKey, $secretKey)
                ->acceptJson()
                ->post(self::API_URL, [
                    'source_addr' => config('services.beem.sender_id'),
                    'encoding' => 0,
                    'message' => $message,
                    'recipients' => [
                        ['recipient_id' => '1', 'dest_addr' => $toPhone],
                    ],
                ]);

            $body = $response->json() ?? $response->body();
            $bodyText = is_string($body) ? $body : json_encode($body);

            SmsLog::create([
                'to_phone' => $toPhone,
                'message' => $message,
                'status' => $response->successful() ? 'sent' : 'failed',
                'provider' => 'beem',
                'response' => $bodyText ?: null,
            ]);

            if (! $response->successful()) {
                Log::error('[BEEM SMS] Send failed', [
                    'phone' => $toPhone,
                    'status' => $response->status(),
                    'body' => $body,
                ]);
            }

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('[BEEM SMS] Exception while sending', [
                'phone' => $toPhone,
                'error' => $e->getMessage(),
            ]);

            SmsLog::create([
                'to_phone' => $toPhone,
                'message' => $message,
                'status' => 'failed',
                'provider' => 'beem',
                'response' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function sendAppointmentCreated(Appointment $appointment): void
    {
        $patient = $appointment->patient;

        if ($patient?->user) {
            $patient->user->notify(new AppointmentCreated($appointment));
        }

        if ($patient?->phone) {
            $this->send($patient->phone, sprintf(
                'Habari %s, miadi yako ya %s katika %s imepangwa tarehe %s saa %s. Tafadhali fika dakika 15 mapema ukiwa na kitambulisho au kadi yako ya afya ya kidijitali kwenye programu ya DHRS.',
                $patient->name,
                $this->appointmentTypeLabel($appointment),
                config('clinic.name'),
                $appointment->scheduled_at->format('d M Y'),
                $appointment->scheduled_at->format('H:i')
            ));
        }

        $this->maybeSendKinCreationFallback($appointment);
    }

    /**
     * Send kin SMS at creation time if appointment is scheduled for today or tomorrow.
     * This closes the gap where kin would otherwise receive no notification for
     * short-lead-time appointments (the 1-day cron checkpoint may have already run).
     *
     * Adds 'kin_creation_fallback' to sent_reminders to prevent duplicate send from cron.
     */
    private function maybeSendKinCreationFallback(Appointment $appointment): void
    {
        $patient = $appointment->patient;

        if (! $patient?->next_of_kin_phone) {
            return;
        }

        $scheduledDate = $appointment->scheduled_at->copy()->startOfDay();
        $daysUntil = (int) now()->startOfDay()->diffInDays($scheduledDate, false);

        $isTodayOrTomorrow = in_array($daysUntil, [0, 1], true);

        if (! $isTodayOrTomorrow) {
            return;
        }

        if (in_array('kin_creation_fallback', $appointment->sent_reminders ?? [], true)) {
            return;
        }

        $anchor = $daysUntil === 0
            ? "leo saa ".$appointment->scheduled_at->format('H:i')
            : "kesho, tarehe ".$appointment->scheduled_at->format('d M Y').' saa '.$appointment->scheduled_at->format('H:i');

        $message = sprintf(
            'Habari %s, hii ni kumbusho kutoka DHRS kwa niaba ya %s kuwa miadi ya %s katika %s imepangwa %s. Tafadhali fika dakika 15 mapema ukiwa na kitambulisho au kadi yako ya afya ya kidijitali kwenye programu ya DHRS. Kwa mabadiliko, wasiliana na kliniki au tumia programu ya DHRS.',
            $patient->next_of_kin ?? $patient->next_of_kin_phone,
            $patient->name,
            $this->appointmentTypeLabel($appointment),
            config('clinic.name'),
            $anchor
        );

        if (! $this->send($patient->next_of_kin_phone, $message)) {
            return;
        }

        $appointment->sent_reminders = array_values(array_unique(array_merge(
            $appointment->sent_reminders ?? [],
            ['kin_creation_fallback']
        )));
        $appointment->save();
    }

    public function sendAppointmentChangeOutcome(
        AppointmentChangeRequest $changeRequest,
        bool $approved,
        ?Carbon $originalScheduledAt = null
    ): void {
        $appointment = $changeRequest->appointment;
        $patient = $appointment->patient;

        if (! $patient?->phone) {
            return;
        }

        $comment = $changeRequest->secretary_comment
            ? ' Maoni ya katibu: '.$changeRequest->secretary_comment
            : '';

        if (! $approved) {
            $message = sprintf(
                'Habari %s, ombi lako la kubadilisha miadi limekataliwa.%s',
                $patient->name,
                $comment
            );
        } elseif ($appointment->isCancelled()) {
            $message = sprintf(
                'Habari %s, ombi lako la kubadilisha miadi limekubaliwa na miadi yako imeghairiwa.%s',
                $patient->name,
                $comment
            );
        } elseif ($originalScheduledAt?->isPast() && $originalScheduledAt->notEqualTo($appointment->scheduled_at)) {
            $message = sprintf(
                'Habari %s, ombi lako la kubadilisha miadi limekubaliwa na umepewa miadi mpya iliyothibitishwa ya %s tarehe %s saa %s.%s',
                $patient->name,
                $this->appointmentTypeLabel($appointment),
                $appointment->scheduled_at->format('d M Y'),
                $appointment->scheduled_at->format('H:i'),
                $comment
            );
        } else {
            $message = sprintf(
                'Habari %s, ombi lako la kubadilisha miadi limekubaliwa. Miadi yako iliyothibitishwa ya %s ni tarehe %s saa %s.%s',
                $patient->name,
                $this->appointmentTypeLabel($appointment),
                $appointment->scheduled_at->format('d M Y'),
                $appointment->scheduled_at->format('H:i'),
                $comment
            );
        }

        $this->send($patient->phone, $message);
    }

    public function sendMaternalCareCompleted(Appointment $appointment): void
    {
        $patient = $appointment->patient;
        if (! $patient) {
            return;
        }

        if ($patient->user) {
            $patient->user->notify(new MaternalCareCompleted($appointment));
        }

        if (! $patient->phone) {
            return;
        }

        $label = $appointment->type === 'antenatal'
            ? 'huduma ya kliniki ya wajawazito'
            : 'huduma ya kliniki baada ya kujifungua';

        $this->send($patient->phone,
            'Hongera '.$patient->name.', umekamilisha '.$label.'. Endelea kutunza afya yako na ya mtoto.'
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

    /**
     * Normalize a phone number to Beem's international format (country code,
     * no leading +). Accepts local (07XXXXXXXX / 7XXXXXXXX) and already
     * international forms.
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 9) {
            return '255'.$digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '255'.substr($digits, 1);
        }

        return $digits;
    }
}
