<?php

namespace Modules\APPOINTMENT\Requests\Appointment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\APPOINTMENT\Support\SerialPolicy;

class ConfirmAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('serial') === '') {
            $this->merge(['serial' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'serial_mode' => ['nullable', 'string', Rule::in(SerialPolicy::MODES)],
            'serial' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ];
    }

    public function serialMode(): ?string
    {
        $mode = $this->validated('serial_mode');

        return is_string($mode) && $mode !== '' ? $mode : null;
    }

    public function serialNumber(): ?int
    {
        $serial = $this->validated('serial');

        return $serial === null ? null : (int) $serial;
    }
}
