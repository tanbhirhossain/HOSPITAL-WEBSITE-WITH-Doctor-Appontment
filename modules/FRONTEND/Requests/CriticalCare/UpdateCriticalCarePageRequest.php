<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Illuminate\Foundation\Http\FormRequest;
use Modules\CORE\Support\Http\Requests\Concerns\SeoRules;

class UpdateCriticalCarePageRequest extends FormRequest
{
    use SeoRules;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'hero_tagline' => ['nullable', 'string', 'max:150'],
            'hero_title' => ['required', 'string', 'max:250'],
            'hero_description' => ['nullable', 'string'],
            'hero_image' => ['nullable', 'string', 'max:500'],
            'hero_gallery' => ['nullable', 'array', 'max:6'],
            'hero_gallery.*' => ['nullable', 'string', 'max:500'],
            'hero_badge_title' => ['nullable', 'string', 'max:150'],
            'hero_badge_subtitle' => ['nullable', 'string', 'max:250'],
            'hero_pills' => ['nullable', 'array'],
            'hero_pills.*' => ['nullable', 'string', 'max:120'],
            'hero_highlights' => ['nullable', 'array'],
            'hero_highlights.*.icon' => ['nullable', 'string', 'max:80'],
            'hero_highlights.*.title' => ['nullable', 'string', 'max:180'],
            'hero_highlights.*.subtitle' => ['nullable', 'string', 'max:250'],
            'hero_highlights.*.url' => ['nullable', 'string', 'max:500'],
            'features_tagline' => ['nullable', 'string', 'max:150'],
            'features_title' => ['nullable', 'string', 'max:250'],
            'features_description' => ['nullable', 'string'],
            'feature_cards' => ['nullable', 'array'],
            'feature_cards.*.icon' => ['nullable', 'string', 'max:80'],
            'feature_cards.*.title' => ['nullable', 'string', 'max:180'],
            'feature_cards.*.description' => ['nullable', 'string'],
            'feature_cards.*.number' => ['nullable', 'string', 'max:20'],
            'units_tagline' => ['nullable', 'string', 'max:150'],
            'units_title' => ['nullable', 'string', 'max:250'],
            'units_description' => ['nullable', 'string'],
            'journey_tagline' => ['nullable', 'string', 'max:150'],
            'journey_title' => ['nullable', 'string', 'max:250'],
            'journey_description' => ['nullable', 'string'],
            'journey_steps' => ['nullable', 'array'],
            'journey_steps.*.step' => ['nullable', 'string', 'max:20'],
            'journey_steps.*.title' => ['nullable', 'string', 'max:180'],
            'journey_steps.*.description' => ['nullable', 'string'],
            'emergency_banner_title' => ['nullable', 'string', 'max:250'],
            'emergency_banner_phone' => ['nullable', 'string', 'max:40'],
            'footer_cta_title' => ['nullable', 'string', 'max:250'],
            'footer_cta_description' => ['nullable', 'string'],
            'footer_cta_primary_btn_text' => ['nullable', 'string', 'max:80'],
            'footer_cta_primary_btn_link' => ['nullable', 'string', 'max:500'],
            'translations' => ['nullable', 'array'],
            'translations.bn' => ['nullable', 'array'],
            'draft_token' => ['nullable', 'string', 'max:100'],
            ...$this->seoRules(),
        ];
    }
}
