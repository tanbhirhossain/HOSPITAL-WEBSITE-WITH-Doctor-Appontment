<?php

namespace Modules\FRONTEND\Requests\NavItem;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\FRONTEND\Models\NavItem;

class StoreNavItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:80'],
            'label_bn' => ['nullable', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:500'],
            'mega_type' => ['nullable', 'string', Rule::in(array_merge([''], NavItem::MEGA_TYPES))],
            'per_page' => ['nullable', 'integer', 'min:4', 'max:16'],
            'description' => ['nullable', 'string', 'max:240'],
            'description_bn' => ['nullable', 'string', 'max:240'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('mega_type') === '') {
            $this->merge(['mega_type' => null]);
        }
    }
}
