<?php

namespace Modules\APPOINTMENT\Support\Transitions;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\Clock;

class RejectTransition implements AppointmentTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'reject';
    }

    public function to(): string
    {
        return Appointment::REJECTED;
    }

    public function from(): array
    {
        return ['pending', 'confirmed'];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(Appointment $appointment, array $context = []): array
    {
        $reason = $context['reason'] ?? null;

        return [
            'status' => Appointment::REJECTED,
            'rejection_reason' => $reason,
            'rejected_at' => $this->clock->now(),
            'serial' => null,
            'serial_mode' => null,
        ];
    }
}
