<?php

namespace Modules\APPOINTMENT\Support;

use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;

/**
 * Turns absence ranges into the set of dates they block.
 *
 * This is the piece the reference project got wrong. Its TimeSlotService
 * did:
 *
 *     ->pluck('date')->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
 *
 * against a table that has no `date` column - only start_date and end_date.
 * Every plucked value was null, `Carbon::parse(null)` returns *now*, and
 * the resulting map contained a single entry for today. A fortnight of
 * leave therefore blocked one day, and the wrong one.
 *
 * Expanding the range here - clamped to the window being asked about - is
 * both correct and cheap, since a month view needs at most 31 iterations.
 */
final class DoctorRestCalendar
{
    public function __construct(
        private readonly DoctorRestRepositoryInterface $rests,
    ) {}

    /**
     * Every date in [from, to] the doctor cannot be booked on.
     *
     * One query for the whole window, not one per day.
     *
     * @return array<string, true>
     */
    public function blockedDays(int $doctorId, Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();

        if ($from->greaterThan($to)) {
            return [];
        }

        $blocked = [];

        foreach ($this->rests->covering($doctorId, $from, $to) as $rest) {
            $start = $this->startOf($rest);

            if ($start === null) {
                continue;
            }

            // Clamp the absence to the window: an absence may begin before
            // it or run past the end of it.
            $windowStart = $start->greaterThan($from) ? $start : $from;

            $end = $this->endOf($rest);
            $windowEnd = $end === null || $end->greaterThan($to) ? $to : $end;

            if ($windowStart->greaterThan($windowEnd)) {
                continue;
            }

            foreach (CarbonPeriod::create($windowStart, $windowEnd) as $day) {
                $blocked[$day->toDateString()] = true;
            }
        }

        return $blocked;
    }

    public function isBlocked(int $doctorId, Carbon|string $date): bool
    {
        $day = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();

        return $this->blockedDays($doctorId, $day, $day) !== [];
    }

    /** @return array<string, true> */
    public function blockedDaysForMonth(int $doctorId, int $year, int $month): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();

        return $this->blockedDays($doctorId, $start, $start->copy()->endOfMonth());
    }

    private function startOf(object $rest): ?Carbon
    {
        $value = $rest->start_date ?? null;

        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }

        return $value ? Carbon::parse((string) $value)->startOfDay() : null;
    }

    private function endOf(object $rest): ?Carbon
    {
        $value = $rest->end_date ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }

        return Carbon::parse((string) $value)->startOfDay();
    }
}
