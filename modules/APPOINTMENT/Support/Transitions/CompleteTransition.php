<?php

namespace Modules\APPOINTMENT\Support\Transitions;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Models\Appointment;

class CompleteTransition implements AppointmentTransition
{
    public function name(): string
    {
        return 'complete';
    }

    public function to(): string
    {
        return Appointment::COMPLETED;
    }

    public function from(): array
    {
        return ['confirmed'];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(Appointment $appointment, array $context = []): array
    {
        return ['status' => Appointment::COMPLETED];
    }
}
