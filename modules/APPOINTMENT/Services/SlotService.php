<?php

namespace Modules\APPOINTMENT\Services;

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;
use Modules\APPOINTMENT\Support\IntervalPolicy;
use Modules\APPOINTMENT\Support\SlotContext;
use Modules\APPOINTMENT\Support\SlotDurationPolicy;
use Modules\APPOINTMENT\Support\SlotStatusResolver;

/**
 * Generates virtual slots for a doctor on a date.
 *
 * Nothing is stored per slot. A slot is derived on demand from the
 * doctor's published schedule for that weekday, split into consultation
 * lengths, then classified against the bookings that already exist. That
 * keeps the schedule editable: change a row and every future date reflects
 * it immediately.
 *
 * Two things can veto a date outright: the doctor publishes no window for
 * that weekday, or the doctor is away. Time off is checked first because
 * it is one query and answers the question for the whole day.
 *
 * This class only orchestrates. Interval choice, consultation length,
 * clock access, absence lookup and status classification are each
 * injected, which is what lets any one of them change without touching
 * this file.
 */
class SlotService
{
    public const FREE = 'free';
    public const BOOKED = 'booked';
    public const EXPIRED = 'expired';

    public function __construct(
        private readonly DoctorScheduleRepositoryInterface $schedules,
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly SlotStatusResolver $statuses,
        private readonly IntervalPolicy $intervals,
        private readonly Clock $clock,
        private readonly DoctorRestCalendar $absences,
        private readonly SlotDurationPolicy $durations,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function generate(int $doctorId, string $date, ?int $interval = null): array
    {
        $day = $this->day($date);

        if ($day === null) {
            return [];
        }

        return $this->build($doctorId, $day, $interval, $this->absences->blockedDays($doctorId, $day, $day));
    }

    /**
     * Slot generation for one date.
     *
     * `$blocked` is passed in rather than looked up so that the range
     * method can resolve a whole month's absences in one query and reuse
     * the answer for every day. Asking per day from here would turn a
     * month view into thirty-odd queries.
     *
     * @param  array<string, true>  $blocked
     * @return array<int, array<string, mixed>>
     */
    private function build(int $doctorId, Carbon $day, ?int $interval, array $blocked): array
    {
        $date = $day->toDateString();

        // Time off outranks the rota: a doctor may publish a Monday clinic
        // and still be on leave this Monday.
        if (isset($blocked[$date])) {
            return [];
        }

        $rows = $this->schedules->forDay($doctorId, $day->format('D'));

        if ($rows->isEmpty()) {
            return [];
        }

        $taken = $this->bookedCounts($doctorId, $date);
        $now = $this->clock->now();
        $slots = [];

        foreach ($rows as $row) {
            // A doctor may publish several windows on one day.
            if ($row->availability_status === 'booked_out') {
                continue;
            }

            $cursor = $this->at($date, (string) $row->start_time, $day);
            $end = $this->at($date, (string) $row->end_time, $day);

            if (! $cursor || ! $end || $end->lessThanOrEqualTo($cursor)) {
                continue;
            }

            // One holding booking fills the slot. Cancel or reject frees
            // it. `max_patients` stays on the schedule as an admin-facing
            // figure (how many the clinic could see) but a second visitor
            // must not take the same time.
            $capacity = 1;
            $length = $this->durations->resolve($row, $interval);

            while ($cursor->copy()->addMinutes($length)->lessThanOrEqualTo($end)) {
                $start = $cursor->copy();
                $stop = $cursor->copy()->addMinutes($length);
                $key = $start->format('H:i');

                $used = $taken[$key] ?? 0;

                $slots[$key] = $this->slot(
                    $start,
                    $stop,
                    new SlotContext(
                        startsAt: $start,
                        endsAt: $stop,
                        now: $now,
                        booked: $used,
                        capacity: $capacity,
                        doctorId: $doctorId,
                        date: $date,
                    ),
                    $row->id,
                );

                $cursor = $stop;
            }
        }

        // Keyed by start time above, so overlapping windows collapse to
        // one slot.
        return array_values($slots);
    }

    /**
     * Slots for a single date.
     *
     * Named to match the reference project's TimeSlotService::getAvailableSlots
     * so the two modules read the same way.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableSlots(int $doctorId, string $date, ?int $interval = null): array
    {
        return $this->generate($doctorId, $date, $interval);
    }

    /**
     * Slots for every date in a range, keyed by date.
     *
     * Dates the doctor does not work, or is away for, are simply absent -
     * which is what makes the result safe to iterate for a calendar.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getTimeSlotDateWise(int $doctorId, string $startDate, string $endDate, ?int $interval = null): array
    {
        $from = $this->day($startDate);
        $to = $this->day($endDate);

        if ($from === null || $to === null || $from->greaterThan($to)) {
            return [];
        }

        // One absence query for the whole range instead of one per day.
        $blocked = $this->absences->blockedDays($doctorId, $from, $to);
        $workingDays = $this->schedules->weekdays($doctorId);

        if ($workingDays === []) {
            return [];
        }

        $out = [];

        foreach ($from->daysUntil($to->copy()->addDay()) as $day) {
            $key = $day->toDateString();

            if (isset($blocked[$key]) || ! in_array($day->format('D'), $workingDays, true)) {
                continue;
            }

            $slots = $this->build($doctorId, $day, $interval, $blocked);

            if ($slots !== []) {
                $out[$key] = $slots;
            }
        }

        return $out;
    }

    /** Only slots that can actually be booked right now. */
    public function bookable(int $doctorId, string $date, ?int $interval = null): array
    {
        return array_values(array_filter(
            $this->generate($doctorId, $date, $interval),
            fn (array $slot): bool => $slot['status'] === self::FREE,
        ));
    }

    public function isBookable(int $doctorId, string $date, string $start): bool
    {
        $slot = $this->find($doctorId, $date, $start);

        return $slot !== null && $slot['status'] === self::FREE;
    }

    /**
     * One slot by start time, or null.
     *
     * AppointmentService used to regenerate every slot twice to read two
     * fields off the result; both callers now share this lookup.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $doctorId, string $date, string $start): ?array
    {
        foreach ($this->generate($doctorId, $date) as $slot) {
            if ($slot['value'] === $start) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function slot(Carbon $start, Carbon $stop, SlotContext $context, int $scheduleId): array
    {
        return [
            'value' => $start->format('H:i'),
            'start' => $start->format('H:i'),
            'end' => $stop->format('H:i'),
            'label' => $start->format('h:i A'),
            'range' => $start->format('h:i A').' – '.$stop->format('h:i A'),
            'status' => $this->statuses->resolve($context),
            'capacity' => $context->capacity,
            'booked' => $context->booked,
            'remaining' => $context->remaining(),
            'schedule_id' => $scheduleId,
        ];
    }

    /** @return array<string, int> */
    private function bookedCounts(int $doctorId, string $date): array
    {
        $counts = [];

        foreach ($this->appointments->holding($doctorId, $date) as $appointment) {
            if (blank($appointment->slot_start)) {
                continue;
            }

            $key = substr((string) $appointment->slot_start, 0, 5);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    private function day(string $date): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function at(string $date, string $time, Carbon $day): ?Carbon
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})/', $time, $m)) {
            return null;
        }

        return $day->copy()->addHours((int) $m[1])->addMinutes((int) $m[2]);
    }
}
