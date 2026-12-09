<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Models\AppointmentSetting;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

function serialApprovalDoctor(): Doctor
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

function serialApprovalMonday(): string
{
    return Carbon::now()->next(Carbon::MONDAY)->toDateString();
}

function bookPublicSlot(Doctor $doctor, string $date, string $time, string $phone): void
{
    test()->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'Patient '.$phone,
        'phone' => $phone,
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => $time,
    ])->assertRedirect();
}

function deskClerk(): \App\Models\User
{
    return userWithPermissions([
        'appointment.view',
        'appointment.confirm',
        'appointment.create',
        'appointment.update',
    ]);
}

it('issues serial 1 then 2 when two bookings are confirmed automatically', function () {
    $doctor = serialApprovalDoctor();
    $date = serialApprovalMonday();

    bookPublicSlot($doctor, $date, '10:00', '01700000011');
    bookPublicSlot($doctor, $date, '10:15', '01700000012');

    $first = Appointment::query()->where('phone', '01700000011')->firstOrFail();
    $second = Appointment::query()->where('phone', '01700000012')->firstOrFail();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$first->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$second->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    expect($first->fresh()->serial)->toBe(1)
        ->and($first->fresh()->status)->toBe(Appointment::CONFIRMED)
        ->and($second->fresh()->serial)->toBe(2)
        ->and($second->fresh()->serial_mode)->toBe('auto');
});

it('accepts a manual serial and continues auto from there', function () {
    $doctor = serialApprovalDoctor();
    $date = serialApprovalMonday();

    bookPublicSlot($doctor, $date, '10:00', '01700000021');
    bookPublicSlot($doctor, $date, '10:15', '01700000022');

    $first = Appointment::query()->where('phone', '01700000021')->firstOrFail();
    $second = Appointment::query()->where('phone', '01700000022')->firstOrFail();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$first->id}/confirm", [
            'serial_mode' => 'manual',
            'serial' => 15,
        ])
        ->assertRedirect();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$second->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    expect($first->fresh()->serial)->toBe(15)
        ->and($first->fresh()->serial_mode)->toBe('manual')
        ->and($second->fresh()->serial)->toBe(16);
});

it('refuses a manual serial that is already issued that day', function () {
    $doctor = serialApprovalDoctor();
    $date = serialApprovalMonday();

    bookPublicSlot($doctor, $date, '10:00', '01700000031');
    bookPublicSlot($doctor, $date, '10:15', '01700000032');

    $first = Appointment::query()->where('phone', '01700000031')->firstOrFail();
    $second = Appointment::query()->where('phone', '01700000032')->firstOrFail();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$first->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    $this->from('/admin/appointments')
        ->actingAs(deskClerk())
        ->patch("/admin/appointments/{$second->id}/confirm", [
            'serial_mode' => 'manual',
            'serial' => 1,
        ])
        ->assertRedirect('/admin/appointments')
        ->assertSessionHas('error');

    expect($second->fresh()->status)->toBe(Appointment::PENDING)
        ->and($second->fresh()->serial)->toBeNull();
});

it('starts automatic serials at the hospital setting', function () {
    AppointmentSetting::current()->fill([
        'serial_mode' => 'auto',
        'serial_start' => 101,
    ])->save();

    $doctor = serialApprovalDoctor();
    $date = serialApprovalMonday();

    bookPublicSlot($doctor, $date, '10:00', '01700000041');

    $appointment = Appointment::query()->firstOrFail();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$appointment->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    expect($appointment->fresh()->serial)->toBe(101);
});

it('lets a clerk change the desk default', function () {
    $this->actingAs(deskClerk())
        ->put('/admin/appointments/settings', [
            'serial_mode' => 'manual',
            'serial_start' => 5,
        ])
        ->assertRedirect();

    $setting = AppointmentSetting::current();

    expect($setting->serial_mode)->toBe('manual')
        ->and($setting->serial_start)->toBe(5);
});

it('reuses a serial after the booking that held it is cancelled', function () {
    $doctor = serialApprovalDoctor();
    $date = serialApprovalMonday();

    bookPublicSlot($doctor, $date, '10:00', '01700000051');
    bookPublicSlot($doctor, $date, '10:15', '01700000052');

    $first = Appointment::query()->where('phone', '01700000051')->firstOrFail();
    $second = Appointment::query()->where('phone', '01700000052')->firstOrFail();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$first->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    expect($first->fresh()->serial)->toBe(1);

    $this->actingAs(userWithPermissions(['appointment.cancel']))
        ->patch("/admin/appointments/{$first->id}/cancel")
        ->assertRedirect();

    expect($first->fresh()->status)->toBe(Appointment::CANCELLED)
        ->and($first->fresh()->serial)->toBeNull();

    $this->actingAs(deskClerk())
        ->patch("/admin/appointments/{$second->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    expect($second->fresh()->serial)->toBe(1);
});
