<?php

namespace Modules\APPOINTMENT\Services;

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;

/**
 * Which dates a doctor can actually be booked on.
 *
 * The booking calendar used to enable every date that was not in the
 * past, so a visitor could pick a Tuesday for a doctor who only works
 * Mondays and be told there were no slots. Availability is now decided
 * from the doctor's published schedule, the same source the slots come
 * from, so the two can never disagree.
 *
 * A date is unavailable when the doctor publishes no schedule for that
 * weekday, the doctor is on leave, the date has passed, or every slot on
 * it is taken or expired.
 */
class AvailabilityService
{
    public function __construct(
        private readonly DoctorScheduleRepositoryInterface $schedules,
        private readonly SlotService $slots,
        private readonly Clock $clock,
        private readonly DoctorRestCalendar $absences,
    ) {}

    /**
     * Availability for one calendar month.
     *
     * @return array<string, array{available: bool, free: int, total: int}>
     */
    public function month(int $doctorId, int $year, int $month): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();

        if (! $start) {
            return [];
        }

        $workingDays = $this->schedules->weekdays($doctorId);

        if ($workingDays === []) {
            return [];
        }

        $today = $this->clock->today();

        // One query covers the whole month's absences; the slot engine
        // would otherwise re-ask for every date it is handed below.
        $blocked = $this->absences->blockedDays($doctorId, $start, $start->copy()->endOfMonth());

        $closed = ['available' => false, 'free' => 0, 'total' => 0];
        $out = [];

        foreach ($start->daysUntil($start->copy()->endOfMonth()) as $day) {
            $key = $day->toDateString();

            // Never worked, and checking it would cost a query per day.
            if (! in_array($day->format('D'), $workingDays, true)) {
                $out[$key] = $closed;

                continue;
            }

            if ($day->lessThan($today)) {
                $out[$key] = $closed;

                continue;
            }

            if (isset($blocked[$key])) {
                $out[$key] = $closed;

                continue;
            }

            $out[$key] = $this->evaluate($doctorId, $day);
        }

        return $out;
    }

    /**
     * @return array{available: bool, free: int, total: int}
     */
    public function day(int $doctorId, Carbon|string $date): array
    {
        $day = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();

        if ($day->lessThan($this->clock->today())) {
            return ['available' => false, 'free' => 0, 'total' => 0];
        }

        if ($this->absences->isBlocked($doctorId, $day)) {
            return ['available' => false, 'free' => 0, 'total' => 0];
        }

        return $this->evaluate($doctorId, $day);
    }

    /**
     * The next dates a doctor can actually be booked on.
     *
     * Used by the profile date pills so they show real availability
     * (leave, full days, past dates) rather than every weekday the
     * rota mentions.
     *
     * @return array<int, array{date: string, weekday: string, day: int, free: int, total: int}>
     */
    public function upcoming(int $doctorId, int $limit = 5): array
    {
        $limit = max(1, min(14, $limit));
        $today = $this->clock->today();
        $out = [];
        $cursor = $today->copy();

        for ($months = 0; $months < 3 && count($out) < $limit; $months++) {
            $days = $this->month($doctorId, (int) $cursor->format('Y'), (int) $cursor->format('n'));

            foreach ($days as $date => $info) {
                if ($date < $today->toDateString() || ! ($info['available'] ?? false)) {
                    continue;
                }

                $day = Carbon::parse($date);
                $out[] = [
                    'date' => $date,
                    'weekday' => $day->format('D'),
                    'day' => (int) $day->format('j'),
                    'free' => $info['free'],
                    'total' => $info['total'],
                ];

                if (count($out) >= $limit) {
                    return $out;
                }
            }

            $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $out;
    }

    /**
     * Slot-level availability for a date already known to be in date and
     * not covered by leave.
     *
     * @return array{available: bool, free: int, total: int}
     */
    private function evaluate(int $doctorId, Carbon $day): array
    {
        $slots = $this->slots->generate($doctorId, $day->toDateString());
        $free = 0;

        foreach ($slots as $slot) {
            if ($slot['status'] === SlotService::FREE) {
                $free += 1;
            }
        }

        return [
            'available' => $free > 0,
            'free' => $free,
            'total' => count($slots),
        ];
    }
}
