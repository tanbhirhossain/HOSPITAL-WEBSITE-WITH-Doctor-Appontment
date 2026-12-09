<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CORE\Support\Http\Requests\Concerns\SeoRules;

class UpdateCareUnitRequest extends FormRequest
{
    use SeoRules;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $unit = $this->route('unit');

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                Rule::unique('care_units', 'slug')->ignore(is_object($unit) ? $unit->id : $unit),
            ],
            'short_description' => ['nullable', 'string'],
            'card_image' => ['nullable', 'string', 'max:500'],
            'hero_title' => ['nullable', 'string', 'max:250'],
            'hero_description' => ['nullable', 'string'],
            'hero_image' => ['nullable', 'string', 'max:500'],
            'hero_badge_title' => ['nullable', 'string', 'max:150'],
            'hero_badge_subtitle' => ['nullable', 'string', 'max:250'],
            'hero_pills' => ['nullable', 'array'],
            'hero_pills.*' => ['nullable', 'string', 'max:80'],
            'overview_tagline' => ['nullable', 'string', 'max:150'],
            'overview_quote' => ['nullable', 'string', 'max:500'],
            'overview_content' => ['nullable', 'string'],
            'overview_banner_image' => ['nullable', 'string', 'max:500'],
            'overview_banner_title' => ['nullable', 'string', 'max:250'],
            'overview_highlights' => ['nullable', 'array'],
            'feature_cards' => ['nullable', 'array'],
            'process_tagline' => ['nullable', 'string', 'max:150'],
            'process_title' => ['nullable', 'string', 'max:250'],
            'process_steps' => ['nullable', 'array'],
            'team_section_title' => ['nullable', 'string', 'max:250'],
            'team_badge_text' => ['nullable', 'string', 'max:150'],
            'team_roles' => ['nullable', 'array'],
            'gallery' => ['nullable', 'array'],
            'gallery_visible' => ['nullable', 'boolean'],
            'assistance_title' => ['nullable', 'string', 'max:250'],
            'assistance_image' => ['nullable', 'string', 'max:500'],
            'assistances' => ['nullable', 'array'],
            'faq_title' => ['nullable', 'string', 'max:250'],
            'faqs' => ['nullable', 'array'],
            'cta_title' => ['nullable', 'string', 'max:250'],
            'cta_description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
            'translations.bn' => ['nullable', 'array'],
            'draft_token' => ['nullable', 'string', 'max:100'],
            ...$this->seoRules(),
        ];
    }
}
