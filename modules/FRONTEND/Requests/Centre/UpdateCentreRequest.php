<?php

namespace Modules\FRONTEND\Requests\Centre;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCentreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $centre = $this->route('centre');

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                Rule::unique('centres', 'slug')->ignore(is_object($centre) ? $centre->id : $centre),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:500'],
            'link_url' => ['nullable', 'string', 'max:500'],
            'link_label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'payload' => ['nullable', 'array'],
            'translations' => ['nullable', 'array'],
            'translations.bn' => ['nullable', 'array'],
            'contents' => ['nullable', 'array'],
            'contents.*.id' => ['nullable', 'integer'],
            'contents.*.type' => ['nullable', 'string', 'max:40'],
            'contents.*.title' => ['nullable', 'string', 'max:250'],
            'contents.*.body' => ['nullable', 'string'],
            'contents.*.icon' => ['nullable', 'string', 'max:40'],
            'contents.*.image' => ['nullable', 'string', 'max:500'],
            'contents.*.sort_order' => ['nullable', 'integer'],
            'contents.*.is_active' => ['nullable', 'boolean'],
            'contents.*.translations' => ['nullable', 'array'],
            // Identifies files uploaded before this record existed. Not a
            // persisted column - consumed by the controller and discarded.
            'draft_token' => ['nullable', 'string', 'max:100'],
        ];
    }
}
