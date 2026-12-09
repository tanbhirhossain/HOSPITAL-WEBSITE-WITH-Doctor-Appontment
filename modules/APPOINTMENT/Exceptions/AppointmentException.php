<?php

namespace Modules\APPOINTMENT\Exceptions;

use RuntimeException;

/**
 * Raised when a booking cannot be made or moved to the requested state.
 *
 * Carries a message safe to show the visitor, so controllers can surface
 * it directly instead of guessing at what went wrong.
 */
class AppointmentException extends RuntimeException
{
    public static function slotTaken(): self
    {
        return new self('That slot has just been taken. Please choose another time.');
    }

    public static function slotExpired(): self
    {
        return new self('That time has already passed. Please choose a later slot.');
    }

    public static function invalidTransition(string $from, string $to): self
    {
        return new self("An appointment that is {$from} cannot be {$to}.");
    }

    public static function serialRequired(): self
    {
        return new self('Enter a serial number, or switch to automatic numbering.');
    }

    public static function serialTaken(int $serial): self
    {
        return new self("Serial {$serial} is already issued for this doctor today.");
    }
}
