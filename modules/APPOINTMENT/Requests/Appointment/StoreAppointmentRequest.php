<?php

namespace Modules\APPOINTMENT\Requests\Appointment;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'consultation_type' => ['nullable', 'string', 'in:in_person,online'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'slot_start' => ['required', 'date_format:H:i'],
            'patient_type' => ['nullable', 'string', 'in:new,returning'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
