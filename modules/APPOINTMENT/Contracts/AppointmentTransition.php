<?php

namespace Modules\APPOINTMENT\Contracts;

use Modules\APPOINTMENT\Models\Appointment;

/**
 * One legal move between appointment states.
 *
 * The lifecycle used to be five methods on AppointmentService, each
 * hard-coding the statuses it would accept, so a new state meant editing
 * the service. Each transition is now a class that declares where it may
 * start and what it writes.
 */
interface AppointmentTransition
{
    /** The name this transition is registered under, e.g. `confirm`. */
    public function name(): string;

    /** The status the appointment ends up in. */
    public function to(): string;

    /** Statuses this transition may be applied from. */
    public function from(): array;

    /**
     * Columns to write. Returned rather than applied, so the service stays
     * the only thing that touches the repository.
     *
     * @param  array<string, mixed>  $context  e.g. a rejection reason
     * @return array<string, mixed>
     */
    public function columns(Appointment $appointment, array $context = []): array;
}
