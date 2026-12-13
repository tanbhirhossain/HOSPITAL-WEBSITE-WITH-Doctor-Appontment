<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Log;
use Modules\FRONTEND\Contracts\SmsGateway;

/**
 * The default gateway: writes the message to the log and sends nothing.
 *
 * This is deliberately honest. Reporting `false` means the caller records
 * the patient as not notified, so the admin screen says so instead of
 * quietly implying a text was delivered.
 */
class LogSmsGateway implements SmsGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function send(?string $to, string $message): bool
    {
        $to = preg_replace('/[^0-9+]/', '', (string) $to);

        if ($to === '' || trim($message) === '') {
            return false;
        }

        Log::info('[home-collection][sms:log] '.$to.' — '.$message);

        return false;
    }
}
