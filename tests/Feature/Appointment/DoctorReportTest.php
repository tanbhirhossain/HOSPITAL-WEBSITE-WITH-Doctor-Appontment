<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

function reportSheetDoctor(): Doctor
{
    $doctor = Doctor::factory()->create([
        'is_active' => true,
        'consultation_fee' => 1500,
    ]);

    DoctorSchedule::factory()->create([
        'doctor_id' => $doctor->id,
        'day_of_week' => 'Mon',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'slot_duration' => 15,
        'availability_status' => 'available',
        'is_active' => true,
    ]);

    return $doctor;
}

function reportSheetMonday(): string
{
    return Carbon::now()->next(Carbon::MONDAY)->toDateString();
}

it('keeps the report away from a user without appointment.report', function () {
    $this->actingAs(userWithPermissions(['appointment.view']))
        ->get('/admin/appointments/reports')
        ->assertForbidden();
});

it('lists a doctor-wise serial sheet for the chosen day', function () {
    $doctor = reportSheetDoctor();
    $date = reportSheetMonday();

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'Report Patient',
        'phone' => '01700000061',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    $appointment = Appointment::query()->firstOrFail();

    $this->actingAs(userWithPermissions(['appointment.confirm']))
        ->patch("/admin/appointments/{$appointment->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    $this->withoutVite()
        ->actingAs(userWithPermissions(['appointment.report']))
        ->get("/admin/appointments/reports?doctor_id={$doctor->id}&from={$date}&to={$date}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('summary.confirmed', 1)
            ->where('summary.billable', 1)
            ->where('rows.0.serial', 1)
            ->where('rows.0.name', 'Report Patient')
        );
});
