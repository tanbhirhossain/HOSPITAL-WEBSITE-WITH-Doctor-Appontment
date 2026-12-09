<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

/**
 * A booked slot stays disabled until the booking is cancelled.
 *
 * The schedule may advertise many patients; public booking is exclusive.
 */

function exclusiveDoctor(): Doctor
{
    $doctor = Doctor::factory()->create(['is_active' => true]);

    DoctorSchedule::factory()->create([
        'doctor_id' => $doctor->id,
        'day_of_week' => 'Mon',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'slot_duration' => 15,
        'max_patients' => 20,
        'availability_status' => 'available',
        'is_active' => true,
    ]);

    return $doctor;
}

function exclusiveSlotMonday(): string
{
    return Carbon::now()->next(Carbon::MONDAY)->toDateString();
}

it('disables a slot after it is booked', function () {
    $doctor = exclusiveDoctor();
    $date = exclusiveSlotMonday();

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'First Patient',
        'phone' => '01700000001',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'doctor_id' => $doctor->id,
        'slot_start' => '10:00',
        'status' => Appointment::PENDING,
    ]);

    $slot = collect($this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}")
        ->assertOk()
        ->json('slots'))
        ->firstWhere('value', '10:00');

    expect($slot['status'])->toBe('booked')
        ->and($slot['remaining'])->toBe(0);
});

it('refuses a second booking of the same slot', function () {
    $doctor = exclusiveDoctor();
    $date = exclusiveSlotMonday();

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'First Patient',
        'phone' => '01700000001',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    $this->from('/appointments/book')
        ->post('/appointments/book', [
            'doctor_id' => $doctor->id,
            'name' => 'Second Patient',
            'phone' => '01700000002',
            'visit_type' => 'In-person',
            'date' => $date,
            'time' => '10:00',
        ])
        ->assertRedirect('/appointments/book')
        ->assertSessionHasErrors('appointment');

    expect(Appointment::query()->where('doctor_id', $doctor->id)->where('slot_start', '10:00')->count())->toBe(1);
});

it('frees the slot when the booking is cancelled', function () {
    $doctor = exclusiveDoctor();
    $date = exclusiveSlotMonday();

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'First Patient',
        'phone' => '01700000001',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    $appointment = Appointment::query()->firstOrFail();
    $appointment->update([
        'status' => Appointment::CANCELLED,
        'cancelled_at' => now(),
    ]);

    $slot = collect($this->getJson("/appointments/slots?doctor_id={$doctor->id}&date={$date}")
        ->assertOk()
        ->json('slots'))
        ->firstWhere('value', '10:00');

    expect($slot['status'])->toBe('free')
        ->and($slot['remaining'])->toBe(1);

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'Next Patient',
        'phone' => '01700000003',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    expect(Appointment::query()->holding()->where('slot_start', '10:00')->count())->toBe(1);
});

it('refuses a second booking from the doctor profile as well', function () {
    $doctor = exclusiveDoctor();
    $date = exclusiveSlotMonday();

    $payload = [
        'doctor_id' => $doctor->id,
        'name' => 'First Patient',
        'phone' => '01700000001',
        'consultation_type' => 'In-Person',
        'date' => $date,
        'time' => '10:00',
        'patient_type' => 'New Patient',
    ];

    $this->post('/appointments', $payload)->assertRedirect();

    $this->from('/doctors/x')
        ->post('/appointments', array_merge($payload, [
            'name' => 'Second Patient',
            'phone' => '01700000002',
        ]))
        ->assertRedirect('/doctors/x')
        ->assertSessionHasErrors('appointment');

    expect(Appointment::query()->where('doctor_id', $doctor->id)->count())->toBe(1);
});

it('lists upcoming dates that still have a free slot', function () {
    $doctor = exclusiveDoctor();
    $date = exclusiveSlotMonday();

    $this->getJson("/appointments/upcoming?doctor_id={$doctor->id}&limit=5")
        ->assertOk()
        ->assertJsonFragment(['date' => $date]);
});
