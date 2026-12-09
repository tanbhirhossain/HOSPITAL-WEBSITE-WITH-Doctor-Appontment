<?php

namespace Modules\APPOINTMENT\Support;

use Illuminate\Support\Carbon;

/**
 * The single source of "now" for slot maths.
 *
 * SlotService used to call the global `now()` several times per request.
 * Injecting this keeps the service free of ambient state, so an expired
 * slot can be tested by advancing the clock rather than by waiting.
 */
class Clock
{
    public function now(): Carbon
    {
        return Carbon::now();
    }

    public function today(): Carbon
    {
        return Carbon::today();
    }
}
