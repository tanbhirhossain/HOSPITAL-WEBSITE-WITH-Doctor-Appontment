<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Modules\FRONTEND\Contracts\SmsGateway;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Support\HomeCollectionRecipient;

/**
 * Delivers notifications and records whether they actually went out.
 *
 * Single responsibility: transport. It does not decide *when* to notify
 * (the events do) or *what* to say (the notification classes do). Both
 * channels are injected, so neither the mailer nor the SMS provider is
 * reached through a service locator.
 */
class HomeCollectionNotifier
{
    public function __construct(
        private readonly SmsGateway $sms,
    ) {}

    /**
     * Alert the internal inbox, and the internal mobile if configured.
     *
     * A dead SMTP host must not turn a stored request into an error page,
     * so transport failures are logged rather than thrown.
     */
    public function sendToInternal(object $notification, ?string $sms, HomeCollection $request): bool
    {
        $delivered = false;

        foreach ($this->internalEmails() as $email) {
            try {
                Notification::send(new HomeCollectionRecipient($email), $notification);

                $delivered = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $internalMobile = config('home_collection.notify_sms');

        if ($sms !== null && $internalMobile) {
            $delivered = $this->sms->send((string) $internalMobile, $sms) || $delivered;
        }

        if ($delivered) {
            $request->forceFill(['notified_at' => now()])->save();
        } else {
            Log::warning('Home collection request stored but no notification could be delivered.', [
                'id' => $request->id,
                'reference' => $request->reference(),
                'gateway' => $this->sms->name(),
            ]);
        }

        return $delivered;
    }

    /**
     * Confirm to the patient by email and text.
     *
     * `patient_notified_at` is stamped only when a channel actually
     * accepted the message. A null there is what makes the admin table say
     * "patient not notified", which is the prompt to phone instead.
     */
    public function sendToPatient(object $notification, ?string $sms, HomeCollection $request): bool
    {
        $delivered = false;

        if ($request->email) {
            try {
                Notification::send(new HomeCollectionRecipient($request->email), $notification);

                $delivered = true;
            } catch (\Throwable $e) {
                report($e);

                Log::warning('Home collection confirmed but the patient email failed.', [
                    'id' => $request->id,
                ]);
            }
        }

        $recipient = new HomeCollectionRecipient($request->email, $request->phone);

        $delivered = $this->sms->send($recipient->smsNumber(), (string) $sms) || $delivered;

        if ($delivered) {
            $request->forceFill(['patient_notified_at' => now()])->save();
        } else {
            Log::warning('Home collection confirmed, but no channel reached the patient. Front desk should phone.', [
                'id' => $request->id,
                'reference' => $request->reference(),
                'gateway' => $this->sms->name(),
            ]);
        }

        return $delivered;
    }

    /** @return array<int, string> */
    private function internalEmails(): array
    {
        $configured = array_filter((array) config('home_collection.notify_emails', []));

        // Fall back to the site's own address rather than silently alerting
        // nobody when the environment leaves this blank.
        return $configured ?: array_filter([config('mail.from.address')]);
    }
}
