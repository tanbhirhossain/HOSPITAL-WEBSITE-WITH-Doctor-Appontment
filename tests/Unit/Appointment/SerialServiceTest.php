<?php

use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Services\AppointmentDesk;
use Modules\APPOINTMENT\Services\SerialService;
use Modules\APPOINTMENT\Support\SerialPolicy;

function serialDesk(int $start = 1, string $mode = 'auto'): AppointmentDesk
{
    $desk = Mockery::mock(AppointmentDesk::class);
    $desk->shouldReceive('serialStart')->andReturn($start)->byDefault();
    $desk->shouldReceive('defaultMode')->andReturn($mode)->byDefault();

    return $desk;
}

afterEach(function () {
    Mockery::close();
});

it('starts at the hospital number when nothing has been issued', function () {
    $repo = Mockery::mock(AppointmentRepositoryInterface::class);
    $repo->shouldReceive('maxSerial')->once()->andReturn(null);

    expect((new SerialService($repo, serialDesk(1)))->next(9, '2026-09-21'))->toBe(1);
});

it('takes the next number after the highest issued serial', function () {
    $repo = Mockery::mock(AppointmentRepositoryInterface::class);
    $repo->shouldReceive('maxSerial')->once()->andReturn(4);

    expect((new SerialService($repo, serialDesk(1)))->next(9, '2026-09-21'))->toBe(5);
});

it('does not drop below the hospital starting number', function () {
    $repo = Mockery::mock(AppointmentRepositoryInterface::class);
    $repo->shouldReceive('maxSerial')->once()->andReturn(null);

    expect((new SerialService($repo, serialDesk(101)))->next(9, '2026-09-21'))->toBe(101);
});

it('assigns a manual serial when it is free', function () {
    $repo = Mockery::mock(AppointmentRepositoryInterface::class);
    $repo->shouldReceive('lockDay')->once();
    $repo->shouldReceive('serialTaken')->once()->andReturn(false);

    $appointment = new Appointment(['doctor_id' => 3, 'appointment_date' => Carbon::parse('2026-09-21')]);
    $appointment->id = 11;

    $serial = (new SerialService($repo, serialDesk()))->assign($appointment, SerialPolicy::MANUAL, 15);

    expect($serial)->toBe(15);
});

it('refuses a manual serial that is already issued', function () {
    $repo = Mockery::mock(AppointmentRepositoryInterface::class);
    $repo->shouldReceive('lockDay')->once();
    $repo->shouldReceive('serialTaken')->once()->andReturn(true);

    $appointment = new Appointment(['doctor_id' => 3, 'appointment_date' => '2026-09-21']);
    $appointment->id = 11;

    (new SerialService($repo, serialDesk()))->assign($appointment, SerialPolicy::MANUAL, 1);
})->throws(AppointmentException::class);
