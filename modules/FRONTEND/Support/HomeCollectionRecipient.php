<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification;
use Modules\FRONTEND\Services\SmsService;

/**
 * Addresses the internal notifications without needing a User account.
 *
 * Home collection requests go to a front-desk inbox, not to a person, so
 * there is no `User` row to notify. This thin notifiable carries an email
 * and an optional phone, which is all `via()` needs.
 */
class HomeCollectionRecipient
{
    use Notifiable;

    public function __construct(
        public readonly ?string $mailAddress,
        public readonly ?string $phone = null,
    ) {}

    public function routeNotificationForMail(): ?string
    {
        return $this->mailAddress;
    }

    /** Digits only, or null when there is no number to text. */
    public function smsNumber(): ?string
    {
        $number = preg_replace('/[^0-9]/', '', (string) $this->phone);

        return $number !== '' ? $number : null;
    }

    /**
     * Notify every configured recipient, swallowing transport failures.
     *
     * A dead SMTP host or an unconfigured gateway must never turn a
     * successfully stored request into an error page for the patient: the
     * row is already saved, so the only thing worth doing is logging.
     *
     * @param  string|null  $sms  Message to text to the internal number, if any.
     * @return bool True if at least one channel accepted the message.
     */
    public static function dispatchToInternal(object $notification, ?string $sms = null): bool
    {
        $emails = (array) config('home_collection.notify_emails', []);
        $phone = config('home_collection.notify_sms', null);

        $sent = false;

        foreach (array_filter($emails) as $email) {
            try {
                Notification::send(new self($email, $phone), $notification);
                $sent = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($sms !== null && $phone) {
            $sent = app(SmsService::class)->send((string) $phone, $sms) || $sent;
        }

        return $sent;
    }
}
