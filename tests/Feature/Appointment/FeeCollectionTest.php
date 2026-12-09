<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Support\FeePolicy;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

function feeTillDoctor(array $fees = []): Doctor
{
    $doctor = Doctor::factory()->create(array_merge([
        'is_active' => true,
        'visiting_fee' => 1500,
        'reporting_fee' => 800,
    ], $fees));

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

    return $doctor->fresh();
}

function feeTillMonday(): string
{
    return Carbon::now()->next(Carbon::MONDAY)->toDateString();
}

function bookThenConfirm(Doctor $doctor, string $date, string $time, string $phone): Appointment
{
    test()->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'Patient '.$phone,
        'phone' => $phone,
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => $time,
    ])->assertRedirect();

    $appointment = Appointment::query()->where('phone', $phone)->firstOrFail();

    test()->actingAs(userWithPermissions(['appointment.confirm']))
        ->patch("/admin/appointments/{$appointment->id}/confirm", ['serial_mode' => 'auto'])
        ->assertRedirect();

    return $appointment->fresh();
}

function feeClerk(array $extra = []): \App\Models\User
{
    return userWithPermissions(array_merge([
        'fee.view',
        'fee.collect',
        'fee.void',
    ], $extra));
}

it('collects the visiting fee from a confirmed appointment', function () {
    $doctor = feeTillDoctor();
    $appointment = bookThenConfirm($doctor, feeTillMonday(), '10:00', '01710000001');

    $this->actingAs(feeClerk())
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect();

    $receipt = FeeCollection::query()->firstOrFail();

    expect($receipt->status)->toBe(FeeCollection::PAID)
        ->and((float) $receipt->amount)->toBe(1500.0)
        ->and((float) $receipt->paid)->toBe(1500.0)
        ->and($receipt->fee_type)->toBe(FeePolicy::VISITING)
        ->and($receipt->appointment_id)->toBe($appointment->id)
        ->and($receipt->receipt_no)->toStartWith('AMZ-R-')
        ->and($appointment->fresh()->paidFee?->id)->toBe($receipt->id);
});

it('applies a discount on the desk', function () {
    $doctor = feeTillDoctor();
    $appointment = bookThenConfirm($doctor, feeTillMonday(), '10:00', '01710000002');

    $this->actingAs(feeClerk())
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::REPORTING,
            'amount' => 800,
            'discount' => 50,
            'payment_method' => FeePolicy::BKASH,
        ])
        ->assertRedirect();

    $receipt = FeeCollection::query()->firstOrFail();

    expect((float) $receipt->paid)->toBe(750.0)
        ->and($receipt->method)->toBe(FeePolicy::BKASH);
});

it('will not collect from a pending booking', function () {
    $doctor = feeTillDoctor();
    $date = feeTillMonday();

    $this->post('/appointments/book', [
        'doctor_id' => $doctor->id,
        'name' => 'Pending Patient',
        'phone' => '01710000003',
        'visit_type' => 'In-person',
        'date' => $date,
        'time' => '10:00',
    ])->assertRedirect();

    $appointment = Appointment::query()->firstOrFail();

    $this->from('/admin/appointments')
        ->actingAs(feeClerk())
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect('/admin/appointments')
        ->assertSessionHas('error');

    expect(FeeCollection::query()->count())->toBe(0);
});

it('refuses a second collection until the first is voided', function () {
    $doctor = feeTillDoctor();
    $appointment = bookThenConfirm($doctor, feeTillMonday(), '10:00', '01710000004');
    $clerk = feeClerk();

    $this->actingAs($clerk)
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect();

    $this->from('/admin/appointments')
        ->actingAs($clerk)
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    $receipt = FeeCollection::query()->firstOrFail();

    $this->actingAs($clerk)
        ->patch("/admin/appointments/collections/{$receipt->id}/void", [
            'reason' => 'Wrong amount',
        ])
        ->assertRedirect();

    expect($receipt->fresh()->status)->toBe(FeeCollection::VOIDED)
        ->and($appointment->fresh()->paidFee)->toBeNull();

    $this->actingAs($clerk)
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'amount' => 1400,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect();

    expect(FeeCollection::query()->paid()->count())->toBe(1)
        ->and((float) FeeCollection::query()->paid()->first()->paid)->toBe(1400.0);
});

it('issues a walk-in receipt without an appointment', function () {
    $doctor = feeTillDoctor();

    $this->actingAs(feeClerk())
        ->post('/admin/appointments/collections', [
            'doctor_id' => $doctor->id,
            'name' => 'Walk In',
            'phone' => '01710000005',
            'fee_type' => FeePolicy::REPORTING,
            'payment_method' => FeePolicy::NAGAD,
        ])
        ->assertRedirect();

    $receipt = FeeCollection::query()->firstOrFail();

    expect($receipt->appointment_id)->toBeNull()
        ->and($receipt->patient_name)->toBe('Walk In')
        ->and((float) $receipt->paid)->toBe(800.0)
        ->and($receipt->method)->toBe(FeePolicy::NAGAD);
});

it('renders the till with listed doctor fees', function () {
    $doctor = feeTillDoctor();

    $this->withoutVite()
        ->actingAs(feeClerk())
        ->get('/admin/appointments/collections')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('doctor_fees', 1)
            ->where('doctor_fees.0.id', $doctor->id)
            ->where('doctor_fees.0.visiting_fee', 1500)
            ->where('doctor_fees.0.reporting_fee', 800)
            ->has('summary')
            ->has('rows')
        );
});

it('keeps the till away from a user without fee.view', function () {
    $this->actingAs(userWithPermissions(['appointment.view']))
        ->get('/admin/appointments/collections')
        ->assertForbidden();
});

it('keeps the ledger away from a user without fee.view', function () {
    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->get('/admin/appointments/ledger')
        ->assertForbidden();
});

it('totals paid receipts on the doctor ledger', function () {
    $doctor = feeTillDoctor();
    $appointment = bookThenConfirm($doctor, feeTillMonday(), '10:00', '01710000006');

    $this->actingAs(feeClerk())
        ->post("/admin/appointments/{$appointment->id}/collect", [
            'fee_type' => FeePolicy::VISITING,
            'discount' => 100,
            'payment_method' => FeePolicy::CASH,
        ])
        ->assertRedirect();

    $today = Carbon::now()->toDateString();

    $this->withoutVite()
        ->actingAs(userWithPermissions(['fee.view']))
        ->get("/admin/appointments/ledger?doctor_id={$doctor->id}&from={$today}&to={$today}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('summary.receipts', 1)
            ->where('summary.net', 1400)
            ->where('summary.visiting_total', 1400)
            ->where('summary.discount_total', 100)
        );
});
