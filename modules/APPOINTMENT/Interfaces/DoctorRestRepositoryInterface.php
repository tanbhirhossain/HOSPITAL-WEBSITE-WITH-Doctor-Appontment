<?php

namespace Modules\APPOINTMENT\Interfaces;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only view of another module's absences, declared here on purpose.
 *
 * APPOINTMENT needs to know when a doctor is away, but it must not reach
 * into DOCTOR's repository - that module's interface is shaped for its own
 * admin screen and would change for reasons that have nothing to do with
 * booking. This interface names only what the slot engine needs, so the
 * two modules stay independently changeable.
 *
 * Mirrors the seam the reference project draws between its APPOINTMENT and
 * WEBSITE modules, except that one is implemented against Eloquent models
 * while this one is implemented against whatever the binding supplies.
 */
interface DoctorRestRepositoryInterface
{
    /**
     * Active absence rows for one doctor whose range intersects the window.
     *
     * Ranges, not single days: a fortnight of leave is one row, and
     * DoctorRestCalendar expands it.
     *
     * @return Collection<int, object> objects exposing start_date/end_date
     */
    public function covering(int $doctorId, Carbon $from, Carbon $to): Collection;
}
