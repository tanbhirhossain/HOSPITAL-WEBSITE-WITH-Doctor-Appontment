<?php

namespace Modules\APPOINTMENT\Contracts;

use Modules\APPOINTMENT\Support\SlotContext;

/**
 * One way a slot can be classified.
 *
 * The status used to be decided by an if/else chain inside SlotService, so
 * every new status meant editing that method. Each rule is now its own
 * class: to add a status, add a rule and register it - no existing class
 * changes.
 */
interface SlotStatusRule
{
    /** The status string this rule assigns, e.g. `expired`. */
    public function status(): string;

    /** Whether this rule applies to the slot being examined. */
    public function matches(SlotContext $context): bool;

    /**
     * Lower runs first, so `expired` is settled before `booked`: a slot
     * that has passed is expired regardless of whether it filled up.
     */
    public function priority(): int;
}
