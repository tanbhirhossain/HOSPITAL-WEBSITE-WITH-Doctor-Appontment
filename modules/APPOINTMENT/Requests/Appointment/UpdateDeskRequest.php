<?php

namespace Modules\APPOINTMENT\Requests\Appointment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\APPOINTMENT\Support\SerialPolicy;

class UpdateDeskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'serial_mode' => ['required', 'string', Rule::in(SerialPolicy::MODES)],
            'serial_start' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function serialMode(): string
    {
        return (string) $this->validated('serial_mode');
    }

    public function serialStart(): int
    {
        return (int) $this->validated('serial_start');
    }
}
