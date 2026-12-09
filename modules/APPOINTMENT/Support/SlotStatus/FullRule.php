<?php

namespace Modules\APPOINTMENT\Support\SlotStatus;

use Modules\APPOINTMENT\Contracts\SlotStatusRule;
use Modules\APPOINTMENT\Support\SlotContext;

/** Every place in this slot is taken. */
class FullRule implements SlotStatusRule
{
    public function status(): string
    {
        return 'booked';
    }

    public function matches(SlotContext $context): bool
    {
        return $context->full();
    }

    public function priority(): int
    {
        return 20;
    }
}
