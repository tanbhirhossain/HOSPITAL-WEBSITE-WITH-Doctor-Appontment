<?php

namespace Modules\SITE\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHeroSlideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:180'],
            'heading_title' => ['nullable', 'string', 'max:180'],
            'highlight_text' => ['nullable', 'string', 'max:180'],
            'image' => ['sometimes', 'required', 'string', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:180'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            // Identifies files uploaded before this record existed. Not a
            // persisted column - consumed by the controller and discarded.
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
