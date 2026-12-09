<?php

namespace Modules\SITE\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SITE\Services\SettingService;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rules are derived from the curated field list so a new setting
     * cannot be saved without also declaring how it validates.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [];

        foreach (SettingService::FIELDS as $key => [$label, $type, $hint]) {
            $rules[$key] = match ($type) {
                'email' => ['nullable', 'email', 'max:150'],
                'url' => ['nullable', 'url', 'max:1000'],
                'tel' => ['nullable', 'string', 'max:40'],
                default => ['nullable', 'string', 'max:2000'],
            };
        }

        return $rules;
    }
}
