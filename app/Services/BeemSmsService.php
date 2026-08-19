<?php

namespace App\Services;

use App\Models\SmsLog;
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
