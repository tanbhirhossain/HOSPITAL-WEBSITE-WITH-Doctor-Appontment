<?php

namespace Tests\Unit\Appointment\Fakes;

use Modules\APPOINTMENT\Contracts\SlotStatusRule;
use Modules\APPOINTMENT\Support\SlotContext;

/**
 * A status that does not exist in the application.
 *
 * It exists only to prove the resolver is open for extension: registering
 * this rule between the expired and full rules changes behaviour without
 * any production class being edited.
 */
class LunchRule implements SlotStatusRule
{
    public function status(): string
    {
        return 'lunch';
    }

    public function matches(SlotContext $context): bool
    {
        $hour = (int) $context->startsAt->format('H');

        return $hour >= 13 && $hour < 14;
    }

    public function priority(): int
    {
        return 15;
    }
}
