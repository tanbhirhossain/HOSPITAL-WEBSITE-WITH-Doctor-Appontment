<?php

namespace Modules\FRONTEND\Exceptions;

use RuntimeException;

/**
 * Raised when a home collection request cannot be moved to the requested
 * state. Carries a message safe to show to staff.
 */
class HomeCollectionException extends RuntimeException
{
    public static function invalidTransition(string $from, string $to): self
    {
        return new self("A request that is {$from} cannot be moved to {$to}. Refresh and try again.");
    }

    public static function unknownTransition(string $name): self
    {
        return new self("There is no such action: {$name}.");
    }

    public static function reasonRequired(): self
    {
        return new self('Tell the patient why the visit cannot happen.');
    }
}
