<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCareTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'role' => ['nullable', 'string', 'max:180'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:4000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
