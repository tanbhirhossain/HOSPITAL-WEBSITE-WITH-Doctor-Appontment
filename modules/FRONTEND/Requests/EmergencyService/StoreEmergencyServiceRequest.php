<?php

namespace Modules\FRONTEND\Requests\EmergencyService;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmergencyServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kicker' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
