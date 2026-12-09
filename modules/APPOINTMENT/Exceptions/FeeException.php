<?php

namespace Modules\APPOINTMENT\Exceptions;

use RuntimeException;

/**
 * Raised when a fee cannot be collected or a receipt cannot be voided.
 *
 * The message is safe to show the clerk.
 */
class FeeException extends RuntimeException
{
    public static function notCollectable(): self
    {
        return new self('Confirm the appointment before collecting a fee.');
    }

    public static function alreadyCollected(): self
    {
        return new self('A fee has already been collected for this appointment.');
    }

    public static function amountRequired(): self
    {
        return new self('Enter the amount to collect, or set a visiting / reporting fee on the doctor.');
    }

    public static function invalidDiscount(): self
    {
        return new self('Discount cannot be negative or more than the fee.');
    }

    public static function alreadyVoided(): self
    {
        return new self('This receipt has already been voided.');
    }

    public static function unknownType(): self
    {
        return new self('Choose visiting fee or reporting fee.');
    }
}
