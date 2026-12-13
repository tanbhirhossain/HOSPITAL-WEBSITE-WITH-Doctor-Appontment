<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Notifications\Notifiable;

/**
 * A notification address that is not a User.
 *
 * Home collection alerts go to a front-desk inbox rather than to a person,
 * so there is no `User` row to notify. This is a value object: it carries
 * an email and a phone and nothing else. Delivery lives in
 * HomeCollectionNotifier, so this class has one reason to change.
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
}
