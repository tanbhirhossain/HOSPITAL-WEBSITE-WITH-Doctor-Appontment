<?php

namespace Modules\APPOINTMENT\Support\SlotStatus;

use Modules\APPOINTMENT\Contracts\SlotStatusRule;
use Modules\APPOINTMENT\Support\SlotContext;

/**
 * The fallback. Registered last so it only applies when nothing else does,
 * which is what keeps the set open: a new rule inserted above it narrows
 * `free` without this class changing.
 */
class FreeRule implements SlotStatusRule
{
    public function status(): string
    {
        return 'free';
    }

    public function matches(SlotContext $context): bool
    {
        return true;
    }

    public function priority(): int
    {
        return PHP_INT_MAX;
    }
}
