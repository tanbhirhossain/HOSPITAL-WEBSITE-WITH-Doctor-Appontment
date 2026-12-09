<?php

namespace Modules\APPOINTMENT\Requests\Appointment;

use Illuminate\Foundation\Http\FormRequest;

class DoctorReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'print' => ['nullable', 'boolean'],
        ];
    }

    public function doctorId(): ?int
    {
        $id = $this->validated('doctor_id');

        return $id ? (int) $id : null;
    }

    public function fromDate(): ?string
    {
        $value = $this->validated('from');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function toDate(): ?string
    {
        $value = $this->validated('to');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
