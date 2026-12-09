<?php

namespace Modules\APPOINTMENT\Services;

/**
 * The public face of "when can this doctor be booked".
 *
 * Slot generation, the month calendar and the "next available dates"
 * list used to live as three separate call sites that could drift.
 * Everything that needs availability — the booking journey, the doctor
 * profile, and the JSON API — goes through here so a leave day or a
 * taken slot can never show as free in one place and taken in another.
 */
class DoctorAvailability
{
    public function __construct(
        private readonly SlotService $slots,
        private readonly AvailabilityService $calendar,
    ) {}

    /**
     * Per-date map for one calendar month.
     *
     * @return array<string, array{available: bool, free: int, total: int}>
     */
    public function month(int $doctorId, int $year, int $month): array
    {
        return $this->calendar->month($doctorId, $year, $month);
    }

    /**
     * Virtual slots for one doctor on one date.
     *
     * @return array<int, array<string, mixed>>
     */
    public function slots(int $doctorId, string $date, ?int $interval = null): array
    {
        return $this->slots->generate($doctorId, $date, $interval);
    }

    /**
     * The next dates that still have a free slot.
     *
     * @return array<int, array{date: string, weekday: string, day: int, free: int, total: int}>
     */
    public function upcoming(int $doctorId, int $limit = 5): array
    {
        return $this->calendar->upcoming($doctorId, $limit);
    }
}
