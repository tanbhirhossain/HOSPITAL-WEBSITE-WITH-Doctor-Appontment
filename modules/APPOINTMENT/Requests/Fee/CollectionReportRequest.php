<?php

namespace Modules\APPOINTMENT\Requests\Fee;

use Illuminate\Foundation\Http\FormRequest;

class CollectionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'print' => ['nullable', 'boolean'],
        ];
    }

    public function fromDate(): ?string
    {
        $value = $this->input('from');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function toDate(): ?string
    {
        $value = $this->input('to');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function userId(): ?int
    {
        $value = $this->input('user_id');

        return is_numeric($value) ? (int) $value : null;
    }
}
