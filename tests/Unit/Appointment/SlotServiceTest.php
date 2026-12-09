<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\APPOINTMENT\Services\SlotService;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\DoctorRestCalendar;
use Modules\APPOINTMENT\Support\IntervalPolicy;
use Modules\APPOINTMENT\Support\SlotDurationPolicy;
use Modules\APPOINTMENT\Support\SlotStatus\ExpiredRule;
use Modules\APPOINTMENT\Support\SlotStatus\FreeRule;
use Modules\APPOINTMENT\Support\SlotStatus\FullRule;
use Modules\APPOINTMENT\Support\SlotStatusResolver;

/**
 * A published window, shaped the way DoctorSchedule rows reach the service.
 */
function window(string $start, string $end, int $capacity = 1, int $id = 1, ?string $status = null, ?int $slotDuration = null): object
{
    return (object) [
        'id' => $id,
        'start_time' => $start,
        'end_time' => $end,
        'max_patients' => $capacity,
        'availability_status' => $status,
        'slot_duration' => $slotDuration,
    ];
}

/**
 * An absence row, shaped the way DoctorRest rows reach the calendar.
 */
function absence(string $start, ?string $end = null): object
{
    return (object) ['start_date' => $start, 'end_date' => $end];
}

function booking(string $slotStart): object
{
    return (object) ['slot_start' => $slotStart];
}

/**
 * Builds the service over mocked repositories so slot maths can be tested
 * without a database or a booted application.
 */
function slotsService(array $windows, array $bookings = [], ?Carbon $now = null, array $absences = []): SlotService
{
    $schedules = Mockery::mock(DoctorScheduleRepositoryInterface::class);
    $schedules->shouldReceive('forDay')->andReturn(new Collection($windows))->byDefault();
    // Ranged lookups filter by published weekday; single-date lookups use
    // forDay above, so this only affects the range tests.
    $schedules->shouldReceive('weekdays')->andReturn(['Mon'])->byDefault();

    $appointments = Mockery::mock(AppointmentRepositoryInterface::class);
    $appointments->shouldReceive('holding')->andReturn(new Collection($bookings))->byDefault();

    $clock = Mockery::mock(Clock::class);
    $clock->shouldReceive('now')->andReturn($now ?? Carbon::parse('2026-09-20 08:00'))->byDefault();
    $clock->shouldReceive('today')->andReturn(($now ?? Carbon::parse('2026-09-20 08:00'))->copy()->startOfDay())->byDefault();

    $rests = Mockery::mock(DoctorRestRepositoryInterface::class);
    $rests->shouldReceive('covering')->andReturn(new Collection($absences))->byDefault();

    $resolver = new SlotStatusResolver([new ExpiredRule(), new FullRule(), new FreeRule()]);

    return new SlotService(
        $schedules,
        $appointments,
        $resolver,
        new IntervalPolicy(),
        $clock,
        new DoctorRestCalendar($rests),
        new SlotDurationPolicy(new IntervalPolicy()),
    );
}

afterEach(function () {
    Mockery::close();
});

it('splits a published window at the default interval', function () {
    $service = slotsService([window('10:00', '11:00')]);

    $slots = $service->generate(1, '2026-09-20');

    expect($slots)->toHaveCount(4)
        ->and(array_column($slots, 'value'))->toBe(['10:00', '10:15', '10:30', '10:45']);
});

it('honours a requested interval', function () {
    $service = slotsService([window('10:00', '11:00')]);

    $slots = $service->generate(1, '2026-09-20', 30);

    expect(array_column($slots, 'value'))->toBe(['10:00', '10:30']);
});

it('falls back to the default interval for an unsupported one', function () {
    $service = slotsService([window('10:00', '11:00')]);

    // 7 minutes is not on the allowed list, so 15 is used.
    expect($service->generate(1, '2026-09-20', 7))->toHaveCount(4);
});

it('leaves a partial trailing window out', function () {
    // 10:00-10:40 holds two full 15 minute slots and ten spare minutes.
    $service = slotsService([window('10:00', '10:40')]);

    expect(array_column($service->generate(1, '2026-09-20'), 'value'))->toBe(['10:00', '10:15']);
});

it('returns nothing for an unparseable date', function () {
    $service = slotsService([window('10:00', '11:00')]);

    expect($service->generate(1, 'not-a-date'))->toBe([]);
});

it('marks slots that have passed as expired', function () {
    $service = slotsService([window('10:00', '11:00')], [], Carbon::parse('2026-09-20 12:00'));

    $slots = $service->generate(1, '2026-09-20');

    expect(array_column($slots, 'status'))->toBe(['expired', 'expired', 'expired', 'expired']);
});

it('marks only the slots that have passed', function () {
    $service = slotsService([window('10:00', '11:00')], [], Carbon::parse('2026-09-20 10:20'));

    $slots = $service->generate(1, '2026-09-20');

    expect($slots[0]['status'])->toBe('expired')   // ended 10:15
        ->and($slots[1]['status'])->toBe('free');  // ends 10:30
});

it('marks a slot booked once one appointment holds it', function () {
    $service = slotsService([window('10:00', '10:30', 1)], [booking('10:00')]);

    $slots = $service->generate(1, '2026-09-20');

    expect($slots[0]['status'])->toBe('booked')
        ->and($slots[0]['remaining'])->toBe(0)
        ->and($slots[1]['status'])->toBe('free');
});

it('does not let max_patients keep a held slot bookable', function () {
    // The schedule advertises 20 patients; a single holding booking still
    // fills the time. Cancel (or reject) is what frees it.
    $service = slotsService([window('10:00', '10:30', 20)], [booking('10:00')]);

    $slots = $service->generate(1, '2026-09-20');

    expect($slots[0]['status'])->toBe('booked')
        ->and($slots[0]['remaining'])->toBe(0)
        ->and($slots[0]['capacity'])->toBe(1);
});

it('ignores bookings with no slot recorded', function () {
    $service = slotsService([window('10:00', '10:30', 1)], [(object) ['slot_start' => null]]);

    expect($service->generate(1, '2026-09-20')[0]['status'])->toBe('free');
});

it('skips windows the doctor has booked out', function () {
    $service = slotsService([window('10:00', '11:00', 1, 1, 'booked_out')]);

    expect($service->generate(1, '2026-09-20'))->toBe([]);
});

it('collapses overlapping windows onto one slot', function () {
    $service = slotsService([window('10:00', '11:00', 1, 1), window('10:00', '11:00', 2, 2)]);

    $slots = $service->generate(1, '2026-09-20');

    expect($slots)->toHaveCount(4)
        ->and(array_column($slots, 'value'))->toBe(['10:00', '10:15', '10:30', '10:45']);
});

it('reports bookable slots only', function () {
    $service = slotsService([window('10:00', '10:30', 1)], [booking('10:00')]);

    expect($service->bookable(1, '2026-09-20'))->toHaveCount(1)
        ->and($service->bookable(1, '2026-09-20')[0]['value'])->toBe('10:15');
});

it('answers whether one slot can be booked', function () {
    $service = slotsService([window('10:00', '10:30', 1)], [booking('10:00')]);

    expect($service->isBookable(1, '2026-09-20', '10:15'))->toBeTrue()
        ->and($service->isBookable(1, '2026-09-20', '10:00'))->toBeFalse()
        ->and($service->isBookable(1, '2026-09-20', '23:00'))->toBeFalse();
});

it('finds a slot once rather than regenerating per field', function () {
    $service = slotsService([window('10:00', '10:30')]);

    $slot = $service->find(1, '2026-09-20', '10:15');

    expect($slot)->not->toBeNull()
        ->and($slot['start'])->toBe('10:15')
        ->and($slot['end'])->toBe('10:30')
        ->and($slot['schedule_id'])->toBe(1);
});

it('returns null for a slot that does not exist', function () {
    $service = slotsService([window('10:00', '10:30')]);

    expect($service->find(1, '2026-09-20', '17:00'))->toBeNull();
});

it('carries capacity and remaining on every slot', function () {
    $service = slotsService([window('10:00', '10:30', 4)], [booking('10:00')]);

    $slot = $service->generate(1, '2026-09-20')[0];

    expect($slot['capacity'])->toBe(1)
        ->and($slot['booked'])->toBe(1)
        ->and($slot['remaining'])->toBe(0);
});

/* ------------------------------------------------------------------
 | Time off
 | ------------------------------------------------------------------ */

it('returns no slots on a day the doctor is on leave', function () {
    // 2026-09-21 is a Monday, and the doctor is away that whole week.
    $service = slotsService([window('10:00', '11:00')], [], null, [absence('2026-09-21', '2026-09-25')]);

    expect($service->generate(1, '2026-09-21'))->toBe([]);
});

it('still returns slots on a working day next to a leave period', function () {
    $service = slotsService([window('10:00', '11:00')], [], null, [absence('2026-09-21', '2026-09-25')]);

    expect($service->generate(1, '2026-09-28'))->toHaveCount(4);
});

it('closes a day covered by an open-ended absence', function () {
    $service = slotsService([window('10:00', '11:00')], [], null, [absence('2026-09-21', null)]);

    expect($service->generate(1, '2026-10-19'))->toBe([]);
});

it('ignores a leave period that has already ended', function () {
    $service = slotsService([window('10:00', '11:00')], [], null, [absence('2026-08-01', '2026-08-10')]);

    expect($service->generate(1, '2026-09-21'))->toHaveCount(4);
});

/* ------------------------------------------------------------------
 | Per-shift consultation length
 | ------------------------------------------------------------------ */

it('uses the consultation length published on the shift', function () {
    // 09:00-10:00 at 30 minutes is two appointments, not four.
    $service = slotsService([window('09:00', '10:00', 1, 1, null, 30)]);

    expect($service->generate(1, '2026-09-21'))->toHaveCount(2);
});

it('lets a requested interval override the published length', function () {
    $service = slotsService([window('09:00', '10:00', 1, 1, null, 30)]);

    expect($service->generate(1, '2026-09-21', 15))->toHaveCount(4);
});

it('falls back to the default when a shift publishes nothing', function () {
    $service = slotsService([window('09:00', '10:00')]);

    expect($service->generate(1, '2026-09-21'))->toHaveCount(4);
});

it('ignores a published length that is not offered', function () {
    $service = slotsService([window('09:00', '10:00', 1, 1, null, 7)]);

    expect($service->generate(1, '2026-09-21'))->toHaveCount(4);
});

it('applies each shift its own length', function () {
    $service = slotsService([
        window('09:00', '10:00', 1, 1, null, 30),
        window('14:00', '15:00', 1, 2, null, 10),
    ]);

    $slots = $service->generate(1, '2026-09-21');

    expect($slots)->toHaveCount(2 + 6);
});

/* ------------------------------------------------------------------
 | Range generation
 | ------------------------------------------------------------------ */

it('keys a date range by date and skips days that cannot be booked', function () {
    $service = slotsService([window('10:00', '11:00')], [], null, [absence('2026-09-28', '2026-09-29')]);

    $out = $service->getTimeSlotDateWise(1, '2026-09-21', '2026-10-05');

    // Mondays in the range: 21 and 28 September, 5 October. The 28th is leave.
    expect(array_keys($out))->toBe(['2026-09-21', '2026-10-05']);
});

it('exposes the reference naming for single-date lookup', function () {
    $service = slotsService([window('10:00', '11:00')]);

    expect($service->getAvailableSlots(1, '2026-09-21'))->toBe($service->generate(1, '2026-09-21'));
});
