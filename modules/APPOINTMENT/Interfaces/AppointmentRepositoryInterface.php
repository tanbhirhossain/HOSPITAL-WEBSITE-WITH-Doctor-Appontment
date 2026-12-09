<?php

namespace Modules\APPOINTMENT\Interfaces;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface AppointmentRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Bookings that still occupy a slot, for one doctor on one date.
     *
     * @return Collection<int, \Modules\APPOINTMENT\Models\Appointment>
     */
    public function holding(int $doctorId, string $date): Collection;

    /**
     * How many of those fall on one specific slot start.
     */
    public function countForSlot(int $doctorId, string $date, string $start): int;

    /** Highest serial already issued for this doctor on this date. */
    public function maxSerial(int $doctorId, string $date): ?int;

    /** Whether that serial is already on any row for the same doctor and date. */
    public function serialTaken(int $doctorId, string $date, int $serial, ?int $exceptId = null): bool;

    /** Lock every booking for that doctor on that date so serials cannot race. */
    public function lockDay(int $doctorId, string $date): void;

    /**
     * Every booking for one doctor in a date range, for the daily sheet.
     *
     * @return Collection<int, \Modules\APPOINTMENT\Models\Appointment>
     */
    public function forDoctorBetween(int $doctorId, string $from, string $to): Collection;
}
