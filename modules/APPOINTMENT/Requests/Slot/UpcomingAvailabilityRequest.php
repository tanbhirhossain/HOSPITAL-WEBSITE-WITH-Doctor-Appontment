<?php

namespace Modules\APPOINTMENT\Requests\Slot;

use Illuminate\Foundation\Http\FormRequest;

/** The next bookable dates for a doctor, for the profile date pills. */
class UpcomingAvailabilityRequest extends FormRequest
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
            'limit' => ['nullable', 'integer', 'min:1', 'max:14'],
        ];
    }

    public function doctorId(): int
    {
        return (int) $this->validated('doctor_id');
    }

    public function dateLimit(): int
    {
        return (int) ($this->validated('limit') ?? 5);
    }
}
