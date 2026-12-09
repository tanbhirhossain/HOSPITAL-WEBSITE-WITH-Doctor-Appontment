<?php

namespace Modules\APPOINTMENT\Support;

use Illuminate\Support\Carbon;

/**
 * Everything a status rule is allowed to know about a slot.
 *
 * Passed in rather than letting rules reach for the database or the clock,
 * which keeps them pure and trivially testable.
 */
final class SlotContext
{
    public function __construct(
        public readonly Carbon $startsAt,
        public readonly Carbon $endsAt,
        public readonly Carbon $now,
        public readonly int $booked,
        public readonly int $capacity,
        public readonly int $doctorId,
        public readonly string $date,
    ) {}

    public function full(): bool
    {
        return $this->booked >= $this->capacity;
    }

    public function past(): bool
    {
        return $this->endsAt->lessThanOrEqualTo($this->now);
    }

    public function remaining(): int
    {
        return max(0, $this->capacity - $this->booked);
    }
}
