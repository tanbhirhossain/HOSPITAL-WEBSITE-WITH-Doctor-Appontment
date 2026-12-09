<?php

use Illuminate\Support\Carbon;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorRest;
use Modules\DOCTOR\Models\DoctorSchedule;

/**
 * Time off, end to end: real migrations, real models, real HTTP.
 *
 * The unit tests cover the arithmetic. These cover the wiring - that the
 * table exists, that the repository is bound, and that a leave row
 * actually reaches the booking calendar through the endpoint.
 *
 * Every date is derived from the clock rather than hard-coded. The
 * availability engine closes past dates, so a test pinned to a literal
 * date would start failing the day that date went by.
 */

/** A month entirely in the future, so nothing in it is closed for lateness. */
function futureMonth(): Carbon
{
    return Carbon::now()->startOfMonth()->addMonth();
}

/** @return array<int, Carbon> */
function mondaysIn(Carbon $month): array
{
    $days = [];

    foreach ($month->copy()->daysUntil($month->copy()->endOfMonth()) as $day) {
        if ($day->isMonday()) {
            $days[] = $day->copy()->startOfDay();
        }
    }

    return $days;
}

/**
 * A doctor with one Monday clinic.
 *
 * `availability_status` is pinned because the factory randomises it, and
 * `booked_out` legitimately produces zero slots - which made these tests
 * flaky until it was set explicitly.
 */
function doctorWithMondayClinic(): Doctor
{
    $doctor = Doctor::factory()->create();

    DoctorSchedule::factory()
        ->for($doctor)
        ->create([
            'day_of_week' => 'Mon',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'slot_duration' => 15,
            'max_patients' => 5,
            'availability_status' => 'available',
            'is_active' => true,
        ]);

    return $doctor;
}

it('closes a day to the slot endpoint when the doctor is on leave', function () {
    $doctor = doctorWithMondayClinic();
    $monday = mondaysIn(futureMonth())[0];

    $this->getJson('/appointments/slots?doctor_id='.$doctor->id.'&date='.$monday->toDateString())
        ->assertOk()
        ->assertJsonCount(4, 'slots');

    DoctorRest::factory()->for($doctor)->create([
        'start_date' => $monday->toDateString(),
        'end_date' => $monday->copy()->addDays(4)->toDateString(),
        'is_active' => true,
    ]);

    $this->getJson('/appointments/slots?doctor_id='.$doctor->id.'&date='.$monday->toDateString())
        ->assertOk()
        ->assertJsonPath('slots', []);
});

it('leaves the following week bookable', function () {
    $doctor = doctorWithMondayClinic();
    [$first, $second] = mondaysIn(futureMonth());

    DoctorRest::factory()->for($doctor)->create([
        'start_date' => $first->toDateString(),
        'end_date' => $first->toDateString(),
        'is_active' => true,
    ]);

    $this->getJson('/appointments/slots?doctor_id='.$doctor->id.'&date='.$second->toDateString())
        ->assertOk()
        ->assertJsonCount(4, 'slots');
});

it('closes every date of a leave range in the availability endpoint', function () {
    $doctor = doctorWithMondayClinic();
    $month = futureMonth();
    [$first, $second, $third] = mondaysIn($month);

    DoctorRest::factory()->for($doctor)->create([
        'start_date' => $second->toDateString(),
        'end_date' => $second->copy()->addDays(6)->toDateString(),
        'is_active' => true,
    ]);

    $response = $this->getJson('/appointments/availability?doctor_id='.$doctor->id.'&month='.$month->format('Y-m'))
        ->assertOk();

    expect($response->json("days.{$first->toDateString()}.available"))->toBeTrue();
    expect($response->json("days.{$second->toDateString()}.available"))->toBeFalse();
    expect($response->json("days.{$third->toDateString()}.available"))->toBeTrue();
});

it('reopens dates when time off is marked inactive', function () {
    $doctor = doctorWithMondayClinic();
    $monday = mondaysIn(futureMonth())[0];

    DoctorRest::factory()->for($doctor)->create([
        'start_date' => $monday->toDateString(),
        'end_date' => $monday->toDateString(),
        'is_active' => false,
    ]);

    $this->getJson('/appointments/slots?doctor_id='.$doctor->id.'&date='.$monday->toDateString())
        ->assertOk()
        ->assertJsonCount(4, 'slots');
});

it('honours the consultation length published on a shift', function () {
    $doctor = doctorWithMondayClinic();
    $monday = mondaysIn(futureMonth())[0];

    DoctorSchedule::query()->where('doctor_id', $doctor->id)->update(['slot_duration' => 30]);

    $this->getJson('/appointments/slots?doctor_id='.$doctor->id.'&date='.$monday->toDateString())
        ->assertOk()
        ->assertJsonCount(2, 'slots');
});

/* ------------------------------------------------------------------ */
/* Admin screens                                                       */
/* ------------------------------------------------------------------ */

it('lists recorded time off on the admin screen', function () {
    $doctor = Doctor::factory()->create();
    $rest = DoctorRest::factory()->for($doctor)->create(['type' => 'hajj']);

    $this->actingAs(userWithPermissions(['doctor-leave.view']))
        ->get('/admin/doctors/time-off')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('rests.data', 1)
            ->where('rests.data.0.id', $rest->id)
            ->where('rests.data.0.type_label', 'Hajj')
            ->where('rests.data.0.doctor_name', $doctor->name)
        );
});

it('records time off from the admin screen', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.create']))
        ->post('/admin/doctors/time-off', [
            'doctor_id' => $doctor->id,
            'start_date' => futureMonth()->toDateString(),
            'end_date' => futureMonth()->addDays(9)->toDateString(),
            'type' => 'leave',
            'reason' => 'Annual leave',
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('doctor_rests', [
        'doctor_id' => $doctor->id,
        'type' => 'leave',
        'reason' => 'Annual leave',
    ]);
});

it('stores an open-ended absence with a null end date', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.create']))
        ->post('/admin/doctors/time-off', [
            'doctor_id' => $doctor->id,
            'start_date' => futureMonth()->toDateString(),
            'end_date' => '',
            'type' => 'abroad',
        ])
        ->assertRedirect();

    $rest = DoctorRest::query()->where('doctor_id', $doctor->id)->firstOrFail();

    expect($rest->end_date)->toBeNull();
    expect($rest->coversDate($rest->start_date->copy()->addYear()))->toBeTrue();
    expect($rest->coversDate($rest->start_date->copy()->subDay()))->toBeFalse();
});

it('rejects an end date before the start date', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.create']))
        ->post('/admin/doctors/time-off', [
            'doctor_id' => $doctor->id,
            'start_date' => futureMonth()->addDays(9)->toDateString(),
            'end_date' => futureMonth()->toDateString(),
            'type' => 'leave',
        ])
        ->assertSessionHasErrors('end_date');
});

it('rejects overlapping time off for the same doctor', function () {
    $doctor = Doctor::factory()->create();
    $month = futureMonth();

    DoctorRest::factory()->for($doctor)->create([
        'start_date' => $month->toDateString(),
        'end_date' => $month->copy()->addDays(9)->toDateString(),
        'is_active' => true,
    ]);

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.create']))
        ->post('/admin/doctors/time-off', [
            'doctor_id' => $doctor->id,
            'start_date' => $month->copy()->addDays(5)->toDateString(),
            'end_date' => $month->copy()->addDays(14)->toDateString(),
            'type' => 'leave',
        ])
        ->assertSessionHasErrors('start_date');
});

it('allows a doctor to be edited without tripping its own overlap check', function () {
    $doctor = Doctor::factory()->create();
    $month = futureMonth();

    $rest = DoctorRest::factory()->for($doctor)->create([
        'start_date' => $month->toDateString(),
        'end_date' => $month->copy()->addDays(9)->toDateString(),
        'is_active' => true,
    ]);

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.update']))
        ->put('/admin/doctors/time-off/'.$rest->id, [
            'doctor_id' => $doctor->id,
            'start_date' => $month->toDateString(),
            'end_date' => $month->copy()->addDays(11)->toDateString(),
            'type' => 'leave',
        ])
        ->assertRedirect();

    expect($rest->fresh()->end_date->toDateString())->toBe($month->copy()->addDays(11)->toDateString());
});

it('deletes time off', function () {
    $doctor = Doctor::factory()->create();
    $rest = DoctorRest::factory()->for($doctor)->create();

    $this->actingAs(userWithPermissions(['doctor-leave.view', 'doctor-leave.delete']))
        ->delete('/admin/doctors/time-off/'.$rest->id)
        ->assertRedirect();

    $this->assertDatabaseMissing('doctor_rests', ['id' => $rest->id]);
});

it('keeps the time off screen away from users without the permission', function () {
    $this->actingAs(userWithPermissions(['doctor.view']))
        ->post('/admin/doctors/time-off', [
            'doctor_id' => Doctor::factory()->create()->id,
            'start_date' => futureMonth()->toDateString(),
        ])
        ->assertForbidden();
});
