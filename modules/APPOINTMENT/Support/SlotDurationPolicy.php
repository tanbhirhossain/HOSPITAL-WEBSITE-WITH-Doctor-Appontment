<?php

namespace Modules\APPOINTMENT\Support;

/**
 * Decides how long one slot lasts.
 *
 * Two inputs, in priority order:
 *
 *  1. an explicit interval from the booking form - the visitor asked for a
 *     length, so honour it (subject to IntervalPolicy's whitelist);
 *  2. the consultation length published on the shift itself.
 *
 * The second is what the reference project was reaching for with its
 * `slot_duration` column. It stored the value but never read it: both of
 * its slot methods hardcoded `$duration = 15`, and the column was missing
 * from the model's `$fillable`, so it could not even be written. Per-shift
 * durations are the point of the column - a 30-minute clinic and a
 * 10-minute follow-up clinic differ - so here it is the fallback rather
 * than dead weight.
 *
 * This lives in its own class so that changing the rule does not mean
 * editing SlotService, and so it can be tested without generating slots.
 */
final class SlotDurationPolicy
{
    public const DEFAULT = IntervalPolicy::DEFAULT;

    public function __construct(
        private readonly IntervalPolicy $intervals,
    ) {}

    /**
     * @param  object  $schedule  a published window exposing slot_duration
     */
    public function resolve(object $schedule, ?int $requested): int
    {
        if ($requested !== null) {
            return $this->intervals->resolve($requested) ?? self::DEFAULT;
        }

        $published = (int) ($schedule->slot_duration ?? 0);

        return in_array($published, IntervalPolicy::ALLOWED, true)
            ? $published
            : self::DEFAULT;
    }
}
