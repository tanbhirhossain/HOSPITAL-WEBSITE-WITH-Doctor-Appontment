<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\FRONTEND\Contracts\SmsGateway;

/**
 * A real gateway, driven entirely by configuration.
 *
 * Bangladeshi providers (SSL Wireless, Bulk SMS BD, Robi) all accept a
 * form POST with an api key, a sender id, the number and the message, so
 * one adapter covers them; only the endpoint changes. Adding a provider
 * with a different shape means adding a second implementation of
 * SmsGateway and binding it — nothing here has to change.
 */
class HttpSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $endpoint,
        private readonly ?string $apiKey,
        private readonly ?string $senderId,
    ) {}

    public function name(): string
    {
        return 'http';
    }

    public function send(?string $to, string $message): bool
    {
        $to = preg_replace('/[^0-9+]/', '', (string) $to);

        if ($to === '' || trim($message) === '') {
            return false;
        }

        if (! $this->endpoint) {
            Log::warning('[home-collection][sms] No endpoint configured for the HTTP gateway.');

            return false;
        }

        try {
            $response = Http::asForm()->timeout(10)->post($this->endpoint, [
                'api_key' => $this->apiKey,
                'senderid' => $this->senderId,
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
}
