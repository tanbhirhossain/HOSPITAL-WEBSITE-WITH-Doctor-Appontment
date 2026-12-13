<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Log;

/**
 * Sends a text message through the configured gateway.
 *
 * Laravel has no built-in `sms` notification channel, and pulling in a
 * provider package for one message would add a dependency and a driver name
 * to the boot sequence. Instead this is called explicitly by
 * HomeCollectionService next to the mail, and reports honestly whether
 * anything left the building.
 *
 * With the default `log` gateway nothing is transmitted: the message is
 * written to the log and the caller records the notification as undelivered,
 * so the admin table shows "patient not notified" instead of quietly
 * pretending it worked. Swap the driver by implementing `sendViaGateway()`.
 */
class SmsService
{
    /** @return bool True only if a gateway actually accepted the message. */
    public function send(?string $to, string $message): bool
    {
        $to = preg_replace('/[^0-9+]/', '', (string) $to);

        if ($to === '' || trim($message) === '') {
            return false;
        }

        $gateway = (string) config('home_collection.sms.gateway', 'log');

        if ($gateway === 'log') {
            Log::info('[home-collection][sms:log] '.$to.' — '.$message);

            return false;
        }

        return $this->sendViaGateway($gateway, $to, $message);
    }

    /**
     * Wire a real provider here.
     *
     * Bangladeshi options are SSL Wireless, Bulk SMS BD and Robi, all of
     * which take a POST with an api key, sender id, number and message. The
     * credentials live in config/home_collection.php and are read from the
     * environment, so no secret is committed.
     */
    private function sendViaGateway(string $gateway, string $to, string $message): bool
    {
        try {
            $endpoint = config("home_collection.sms.endpoints.{$gateway}");

            if (! $endpoint) {
                Log::warning("[home-collection][sms] No endpoint configured for gateway '{$gateway}'.");

                return false;
            }

            $response = \Illuminate\Support\Facades\Http::asForm()
                ->timeout(10)
                ->post($endpoint, [
                    'api_key' => config('home_collection.sms.api_key'),
                    'senderid' => config('home_collection.sms.sender_id'),
                    'number' => $to,
                    'message' => $message,
                ]);

            if (! $response->successful()) {
                Log::warning('[home-collection][sms] Gateway rejected the message.', [
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Grameenphone-style mask so a logged message reads like a real one. */
    public function mask(string $phone): string
    {
        return strlen($phone) > 5
            ? substr($phone, 0, 3).str_repeat('•', strlen($phone) - 5).substr($phone, -2)
            : $phone;
    }
}
