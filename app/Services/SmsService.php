<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Simulated SMS sender. Logs to sms_logs table and the Laravel log
     * instead of calling a real gateway (e.g. Africa's Talking).
     * Swap the body of this method for a real HTTP call when ready.
     */
    public function send(string $phone, string $message): bool
    {
        if (empty($phone)) {
            return false;
        }

        Log::info("[SMS SIMULATED] To: {$phone} | Message: {$message}");

        SmsLog::create([
            'to_phone' => $phone,
            'message'  => $message,
            'status'   => 'sent',
        ]);

        return true;
    }
}