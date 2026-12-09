<?php

namespace Modules\APPOINTMENT\Support\Transitions;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\Clock;

class ConfirmTransition implements AppointmentTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'confirm';
    }

    public function to(): string
    {
        return Appointment::CONFIRMED;
    }

    public function from(): array
    {
        return ['pending'];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(Appointment $appointment, array $context = []): array
    {
        $columns = [
            'status' => Appointment::CONFIRMED,
            'confirmed_at' => $this->clock->now(),
        ];

        if (array_key_exists('serial', $context)) {
            $columns['serial'] = $context['serial'];
        }

        if (array_key_exists('serial_mode', $context)) {
            $columns['serial_mode'] = $context['serial_mode'];
        }

        return $columns;
    }
}
