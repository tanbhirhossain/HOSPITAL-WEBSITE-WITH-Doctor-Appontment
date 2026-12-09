<?php

namespace Modules\APPOINTMENT\Support\Transitions;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\Clock;

class CancelTransition implements AppointmentTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'cancel';
    }

    public function to(): string
    {
        return Appointment::CANCELLED;
    }

    public function from(): array
    {
        return ['pending', 'confirmed'];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(Appointment $appointment, array $context = []): array
    {
        $reason = $context['reason'] ?? null;
        $notes = $appointment->notes;

        if ($reason) {
            $notes = trim(($notes ? $notes.' | ' : '').'Cancelled: '.$reason);
        }

        return [
            'status' => Appointment::CANCELLED,
            'cancelled_at' => $this->clock->now(),
            'notes' => $notes,
            // The number goes back into the pool so the next confirmation
            // can reuse it. Printed history is the appointment row itself.
            'serial' => null,
            'serial_mode' => null,
        ];
    }
}
