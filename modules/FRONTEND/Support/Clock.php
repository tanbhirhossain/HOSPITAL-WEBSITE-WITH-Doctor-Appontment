<?php

namespace Modules\FRONTEND\Support;

use Carbon\CarbonImmutable;

/**
 * The current time, injected rather than called.
 *
 * Same reason APPOINTMENT has one: tests and transitions need to agree on
 * what "now" is, and `now()` scattered through a service cannot be faked.
 */
class Clock
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }
}
