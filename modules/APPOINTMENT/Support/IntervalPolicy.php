<?php

namespace Modules\APPOINTMENT\Support;

/**
 * Decides how long a slot lasts.
 *
 * Slot length was a private method inside SlotService, mixing a business
 * rule with slot generation. Keeping it here means a clinic that wants
 * 20-minute consultations changes one class.
 */
class IntervalPolicy
{
    public const DEFAULT = 15;

    /** @var array<int, int> */
    public const ALLOWED = [5, 10, 15, 20, 30, 60];

    /**
     * The requested interval if it is one we offer, otherwise null.
     *
     * Null deliberately means "no preference" rather than "the default".
     * SlotDurationPolicy needs to tell those apart: a visitor who asks for
     * 15 minutes should get 15 minutes even on a shift published at 30,
     * while a visitor who asked for nothing should get whatever that
     * shift publishes. Collapsing null to DEFAULT here destroyed that
     * distinction, which is why per-shift durations never took effect.
     */
    public function resolve(?int $requested): ?int
    {
        if ($requested === null || ! in_array($requested, self::ALLOWED, true)) {
            return null;
        }

        return $requested;
    }
}
