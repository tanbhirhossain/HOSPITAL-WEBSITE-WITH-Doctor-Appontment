<?php

namespace Modules\SITE\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\SITE\Models\SocialLink;

class UpdateSocialLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var SocialLink $link */
        $link = $this->route('social_link');

        return [
            'platform' => [
                'sometimes', 'required', 'string', 'max:40',
                Rule::in(array_keys(SocialLink::PLATFORMS)),
                Rule::unique('social_links', 'platform')->ignore($link?->id),
            ],
            'label' => ['nullable', 'string', 'max:120'],
            'url' => ['sometimes', 'required', 'url', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
