<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\APPOINTMENT\Services\AvailabilityService;
use Modules\APPOINTMENT\Services\SlotService;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;
use Modules\APPOINTMENT\Support\IntervalPolicy;
use Modules\APPOINTMENT\Support\SlotDurationPolicy;
use Modules\APPOINTMENT\Support\SlotStatus\ExpiredRule;
use Modules\APPOINTMENT\Support\SlotStatus\FreeRule;
use Modules\APPOINTMENT\Support\SlotStatus\FullRule;
use Modules\APPOINTMENT\Support\SlotStatusResolver;

/**
 * Builds the availability service over a real SlotService so the two can
 * never disagree: both read the same mocked schedule.
 */
/** A single published window, reused by the leave tests below. */
function mondayWindow(): object
{
    return (object) [
        'id' => 1,
        'start_time' => '10:00',
        'end_time' => '10:30',
        'max_patients' => 1,
        'availability_status' => null,
        'slot_duration' => null,
    ];
}

function availabilityService(array $workingDays, array $windows, array $bookings = [], string $now = '2026-09-20 08:00', array $absences = []): AvailabilityService
{
    $schedules = Mockery::mock(DoctorScheduleRepositoryInterface::class);
    $schedules->shouldReceive('forDay')->andReturnUsing(
        fn (int $doctorId, string $weekday) => new Collection(
            in_array($weekday, ['Mon'], true) ? $windows : [],
        ),
    );
    $schedules->shouldReceive('weekdays')->andReturn($workingDays);

    $appointments = Mockery::mock(AppointmentRepositoryInterface::class);
    $appointments->shouldReceive('holding')->andReturn(new Collection($bookings));

    $clock = Mockery::mock(Clock::class);
    $clock->shouldReceive('now')->andReturn(Carbon::parse($now));
    $clock->shouldReceive('today')->andReturn(Carbon::parse($now)->startOfDay());

    $rests = Mockery::mock(DoctorRestRepositoryInterface::class);
    $rests->shouldReceive('covering')->andReturnUsing(function (int $doctorId, $from, $to) use ($absences) {
        $matched = [];

        foreach ($absences as $absence) {
            $start = Carbon::parse($absence->start_date)->startOfDay();
            $end = $absence->end_date ? Carbon::parse($absence->end_date)->startOfDay() : null;

            if ($start->greaterThan($to) || ($end !== null && $end->lessThan($from))) {
                continue;
            }

            $matched[] = $absence;
        }

        return new Collection($matched);
    });

    $calendar = new DoctorRestCalendar($rests);

    $slots = new SlotService(
        $schedules,
        $appointments,
        new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]),
        new IntervalPolicy(),
        $clock,
        $calendar,
        new SlotDurationPolicy(new IntervalPolicy()),
    );

    return new AvailabilityService($schedules, $slots, $clock, $calendar);
}

afterEach(function () {
    Mockery::close();
});

it('marks a working day with room as available', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    // 2026-09-21 is a Monday.
    expect($service->day(1, '2026-09-21'))->toBe(['available' => true, 'free' => 2, 'total' => 2]);
});

it('marks a day the doctor does not work as unavailable', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    // Tuesday: the schedule returns no windows for this weekday.
    expect($service->day(1, '2026-09-22')['available'])->toBeFalse();
});

it('marks a day that has passed as unavailable', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    expect($service->day(1, '2026-09-14')['available'])->toBeFalse();
});

it('marks a fully booked day as unavailable', function () {
    $service = availabilityService(
        ['Mon'],
        [(object) ['id' => 1, 'start_time' => '10:00', 'end_time' => '10:15', 'max_patients' => 1, 'availability_status' => null]],
        [(object) ['slot_start' => '10:00']],
    );

    expect($service->day(1, '2026-09-21'))->toBe(['available' => false, 'free' => 0, 'total' => 1]);
});

it('returns an entry for every day of the month', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    $days = $service->month(1, 2026, 9);

    expect($days)->toHaveCount(30)
        ->and(array_key_first($days))->toBe('2026-09-01')
        ->and(array_key_last($days))->toBe('2026-09-30');
});

it('marks non-working weekdays unavailable for the whole month', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    $days = $service->month(1, 2026, 9);

    // 2026-09-01 is a Tuesday, and only Mondays are worked.
    expect($days['2026-09-01'])->toBe(['available' => false, 'free' => 0, 'total' => 0]);
});

it('only offers working days that have not passed', function () {
    $service = availabilityService(['Mon'], [(object) [
        'id' => 1, 'start_time' => '10:00', 'end_time' => '10:30',
        'max_patients' => 1, 'availability_status' => null,
    ]]);

    $available = array_filter(
        $service->month(1, 2026, 9),
        fn (array $day): bool => $day['available'],
    );

    // Every Monday in September 2026: the 7th, 14th, 21st and 28th.
    expect(array_keys($available))->toBe(['2026-09-21', '2026-09-28']);
});

it('reports nothing when the doctor publishes no schedule', function () {
    $service = availabilityService([], []);

    expect($service->month(1, 2026, 9))->toBe([]);
});

/* ------------------------------------------------------------------
 | Time off
 | ------------------------------------------------------------------ */

it('marks a day the doctor is on leave as unavailable', function () {
    // 2026-09-21 is a Monday and normally has two free slots.
    $service = availabilityService(['Mon'], [mondayWindow()], [], '2026-09-20 08:00', [
        (object) ['start_date' => '2026-09-21', 'end_date' => '2026-09-25'],
    ]);

    expect($service->day(1, '2026-09-21'))->toBe(['available' => false, 'free' => 0, 'total' => 0]);
});

it('leaves the rest of the month bookable', function () {
    $service = availabilityService(['Mon'], [mondayWindow()], [], '2026-09-20 08:00', [
        (object) ['start_date' => '2026-09-21', 'end_date' => '2026-09-25'],
    ]);

    expect($service->day(1, '2026-09-28'))->toBe(['available' => true, 'free' => 2, 'total' => 2]);
});

it('closes every date of a leave range in the month view', function () {
    $service = availabilityService(['Mon'], [mondayWindow()], [], '2026-09-01 08:00', [
        (object) ['start_date' => '2026-09-14', 'end_date' => '2026-09-27'],
    ]);

    $month = $service->month(1, 2026, 9);

    // September 2026 has five Mondays: 7, 14, 21, 28 plus the 7th before the leave.
    expect($month['2026-09-07']['available'])->toBeTrue();
    expect($month['2026-09-14']['available'])->toBeFalse();
    expect($month['2026-09-21']['available'])->toBeFalse();
    expect($month['2026-09-28']['available'])->toBeTrue();
});
