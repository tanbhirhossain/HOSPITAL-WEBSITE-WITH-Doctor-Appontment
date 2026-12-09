<?php

namespace Modules\APPOINTMENT\Support\SlotStatus;

use Modules\APPOINTMENT\Contracts\SlotStatusRule;
use Modules\APPOINTMENT\Support\SlotContext;

/** The slot's window has already closed. */
class ExpiredRule implements SlotStatusRule
{
    public function status(): string
    {
        return 'expired';
    }

    public function matches(SlotContext $context): bool
    {
        return $context->past();
    }

    public function priority(): int
    {
        return 10;
    }
}
