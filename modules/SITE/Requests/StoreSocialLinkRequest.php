<?php

namespace Modules\SITE\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\SITE\Models\SocialLink;

class StoreSocialLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One row per platform: the footer renders a fixed icon set,
            // so two Facebook links would both show the same glyph.
            'platform' => [
                'required', 'string', 'max:40',
                Rule::in(array_keys(SocialLink::PLATFORMS)),
                Rule::unique('social_links', 'platform'),
            ],
            'label' => ['nullable', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
