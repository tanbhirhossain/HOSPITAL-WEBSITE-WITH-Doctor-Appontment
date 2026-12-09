<?php

use Illuminate\Support\Carbon;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

/**
 * The public availability endpoints.
 *
 * These cover the behaviour that was added for the booking calendar: a
 * date the doctor does not work, or that is full, must not be offered as
 * selectable.
 */

/**
 * A doctor who publishes one window on the given weekday.
 *
 * `slot_duration` is pinned to the engine default: the factory randomises
 * it, and several of these tests assert an exact slot count for a
 * specific interval, which a random duration would break intermittently.
 */
function doctorWorkingOn(string $weekday, string $start = '09:00', string $end = '10:00', ?int $slotDuration = 15): Doctor
{
    $doctor = Doctor::factory()->create(['is_active' => true]);

    DoctorSchedule::factory()->create([
        'doctor_id' => $doctor->id,
        'day_of_week' => $weekday,
        'start_time' => $start,
        'end_time' => $end,
        'slot_duration' => $slotDuration,
        'availability_status' => 'available',
        'is_active' => true,
    ]);

    return $doctor;
}

function nextWeekday(int $dayOfWeek): string
{
    return now()->next($dayOfWeek)->toDateString();
}

it('returns slots for a date the doctor works', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::MONDAY);

    $response = $this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}");

    $response->assertOk()
        ->assertJsonPath('date', $date)
        ->assertJsonPath('interval', 15)
        ->assertJsonStructure(['date', 'interval', 'slots']);

    // 09:00-10:00 split at the default 15 minute interval.
    expect($response->json('slots'))->toHaveCount(4);
});

it('returns no slots for a date the doctor does not work', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::TUESDAY);

    $this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}")
        ->assertOk()
        ->assertJsonPath('slots', []);
});

it('splits slots at a requested interval', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::MONDAY);

    $this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}&interval=30")
        ->assertOk()
        ->assertJsonPath('interval', 30);

    expect($this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}&interval=30")->json('slots'))
        ->toHaveCount(2);
});

it('marks a working day as available', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::MONDAY);
    $month = substr($date, 0, 7);

    $this->getJson("/appointments/availability?doctor_id={$doctor->id}&month={$month}")
        ->assertOk()
        ->assertJsonStructure(['doctor_id', 'month', 'days'])
        ->assertJsonPath("days.{$date}.available", true);
});

it('marks a day the doctor does not work as unavailable', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::TUESDAY);
    $month = substr($date, 0, 7);

    $this->getJson("/appointments/availability?doctor_id={$doctor->id}&month={$month}")
        ->assertOk()
        ->assertJsonPath("days.{$date}.available", false);
});

it('covers every day of the requested month', function () {
    $doctor = doctorWorkingOn('Mon');
    $month = now()->format('Y-m');

    $days = $this->getJson("/appointments/availability?doctor_id={$doctor->id}&month={$month}")
        ->assertOk()
        ->json('days');

    expect($days)->toHaveCount(now()->daysInMonth())
        ->and(array_key_first($days))->toBe($month.'-01');
});

it('marks days that have passed as unavailable', function () {
    $doctor = doctorWorkingOn('Mon');
    $month = now()->format('Y-m');

    $days = $this->getJson("/appointments/availability?doctor_id={$doctor->id}&month={$month}")
        ->assertOk()
        ->json('days');

    $yesterday = now()->subDay();

    // Only meaningful when yesterday is still inside the month on screen.
    if ($yesterday->format('Y-m') === $month) {
        expect($days[$yesterday->toDateString()]['available'])->toBeFalse();
    } else {
        expect($days)->toHaveKey($month.'-01');
    }
});

it('rejects a slot request with no doctor', function () {
    $this->getJson('/appointments/slots?date='.now()->toDateString())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('doctor_id');
});

it('rejects a slot request with a malformed date', function () {
    $doctor = Doctor::factory()->create(['is_active' => true]);

    $this->getJson("/appointments/slots?doctor_id={$doctor->id}&date=20-09-2026")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date');
});

it('rejects an interval that is not offered', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::MONDAY);

    $this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}&interval=7")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('interval');
});

it('rejects an availability request for an unknown doctor', function () {
    $this->getJson('/appointments/availability?doctor_id=999999&month='.now()->format('Y-m'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('doctor_id');
});

it('accepts a year and month instead of a month string', function () {
    $doctor = doctorWorkingOn('Mon');
    $date = nextWeekday(Carbon::MONDAY);

    $this->getJson('/appointments/availability?doctor_id='.$doctor->id
        .'&year='.substr($date, 0, 4)
        .'&month_number='.substr($date, 5, 2))
        ->assertOk()
        ->assertJsonPath("days.{$date}.available", true);
});
