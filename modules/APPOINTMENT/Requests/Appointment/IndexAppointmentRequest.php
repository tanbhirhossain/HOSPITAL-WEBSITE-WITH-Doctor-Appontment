<?php

namespace Modules\APPOINTMENT\Requests\Appointment;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexAppointmentRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.status' => ['nullable', 'array'],
            'filters.status.*' => ['string'],
            'filters.doctor_id' => ['nullable', 'array'],
            'filters.doctor_id.*' => ['integer'],
            'filters.appointment_date' => ['nullable', 'array'],
            'filters.appointment_date.from' => ['nullable', 'date_format:Y-m-d'],
            'filters.appointment_date.to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
