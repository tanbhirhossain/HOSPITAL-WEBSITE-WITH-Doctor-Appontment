<?php

namespace Modules\APPOINTMENT\Requests\Fee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\APPOINTMENT\Models\FeeCollection;

class TillRequest extends FormRequest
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
            'day' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'string', Rule::in([FeeCollection::PAID, FeeCollection::VOIDED])],
        ];
    }

    public function doctorId(): ?int
    {
        $id = $this->validated('doctor_id');

        return $id ? (int) $id : null;
    }

    public function tillDay(): ?string
    {
        $day = $this->validated('day');

        return is_string($day) && $day !== '' ? $day : null;
    }

    public function tillStatus(): ?string
    {
        $status = $this->validated('status');

        return is_string($status) && $status !== '' ? $status : null;
    }
}
