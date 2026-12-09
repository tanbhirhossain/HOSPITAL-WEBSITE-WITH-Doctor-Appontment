<?php

namespace Modules\APPOINTMENT\Support\Transitions;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Models\Appointment;

class ReopenTransition implements AppointmentTransition
{
    public function name(): string
    {
        return 'reopen';
    }

    public function to(): string
    {
        return Appointment::PENDING;
    }

    public function from(): array
    {
        return ['cancelled', 'rejected'];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(Appointment $appointment, array $context = []): array
    {
        return [
            'status' => Appointment::PENDING,
            'cancelled_at' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            // A reopened request goes through confirmation again, so the
            // old serial is released rather than colliding with a new one.
            'serial' => null,
            'serial_mode' => null,
            'confirmed_at' => null,
        ];
    }
}
