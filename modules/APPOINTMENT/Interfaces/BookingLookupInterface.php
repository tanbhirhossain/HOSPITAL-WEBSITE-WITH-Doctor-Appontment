<?php

namespace Modules\APPOINTMENT\Interfaces;

/**
 * The reference data the booking screens need from the clinical side.
 *
 * Declared here, in the module that consumes it, and bound to an
 * implementation in the provider. The booking code depends on this rather
 * than on Eloquent models or on another module's service, so the query
 * behind it can change without touching anything above.
 */
interface BookingLookupInterface
{
    /**
     * Doctors who may be booked.
     *
     * @return array<int, array<string, mixed>>
     */
    public function doctors(): array;

    /**
     * Departments offered by the booking form.
     *
     * @return array<int, array<string, mixed>>
     */
    public function departments(): array;

    /**
     * id => name pairs for the admin filter.
     *
     * @return array<int, string>
     */
    public function doctorNames(): array;
}
