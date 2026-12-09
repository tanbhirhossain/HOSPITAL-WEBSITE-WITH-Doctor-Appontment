<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Services\AppointmentDesk;

/**
 * The lists the staff booking screen offers.
 *
 * These were built inline in AppointmentController, mixing query and
 * formatting into the transport layer. The controller now asks for the
 * options and passes them straight through.
 */
class AppointmentFormOptions
{
    public function __construct(
        private readonly BookingLookupInterface $lookup,
        private readonly Clock $clock,
        private readonly AppointmentDesk $desk,
    ) {}

    /** @return array<string, mixed> */
    public function forCreate(): array
    {
        return [
            'doctors' => $this->lookup->doctors(),
            'departments' => $this->lookup->departments(),
            'consultationTypes' => Appointment::CONSULTATION_TYPES,
            'patientTypes' => Appointment::PATIENT_TYPES,
            // Staff booking is not restricted to today onwards: a desk
            // may be recording something already in progress.
            'today' => $this->clock->today()->toDateString(),
        ];
    }

    /** @return array<string, mixed> */
    public function forIndex(): array
    {
        return [
            'doctors' => $this->lookup->doctorNames(),
            'statuses' => Appointment::STATUSES,
            'serial_mode' => $this->desk->defaultMode(),
            'serial_modes' => SerialPolicy::MODES,
            'fee_types' => FeePolicy::TYPES,
            'payment_methods' => FeePolicy::METHODS,
            'fee_type_labels' => FeePolicy::TYPE_LABELS,
            'payment_method_labels' => FeePolicy::METHOD_LABELS,
        ];
    }
}
