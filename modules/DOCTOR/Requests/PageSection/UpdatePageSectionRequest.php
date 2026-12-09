<?php

namespace Modules\DOCTOR\Requests\PageSection;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $section = $this->route('section') ?? $this->route('pageSection');

        return [
            'section_key' => [
                'required',
                'string',
                'max:120',
                Rule::unique('page_sections', 'section_key')->ignore(is_object($section) ? $section->id : $section),
            ],
            'badge' => ['nullable', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:250'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'primary_button_text' => ['nullable', 'string', 'max:80'],
            'primary_button_url' => ['nullable', 'string', 'max:500'],
            'secondary_button_text' => ['nullable', 'string', 'max:80'],
            'secondary_button_url' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['section_key' => 'section key'];
    }
}
