<?php

namespace Modules\FRONTEND\Contracts;

/**
 * One way of getting a text message to a phone.
 *
 * Home collection is the first feature that texts anyone, but it will not
 * be the last (report-ready alerts, appointment reminders). Depending on
 * this contract rather than on a concrete service means a provider can be
 * swapped, or a second one added, without editing the caller.
 */
interface SmsGateway
{
    /**
     * Send one message.
     *
     * @return bool True only if the gateway accepted the message for delivery.
     *              False means nothing left the building, which callers must
     *              treat as "the patient was not told".
     */
    public function send(?string $to, string $message): bool;

    /** A label for logs and the admin screen, e.g. `log`, `sslwireless`. */
    public function name(): string;
}
