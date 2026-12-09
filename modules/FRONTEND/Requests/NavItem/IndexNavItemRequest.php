<?php

namespace Modules\FRONTEND\Requests\NavItem;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexNavItemRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
            'filters.mega_type' => ['nullable', 'array'],
            'filters.mega_type.*' => ['nullable', 'string', 'max:40'],
        ];
    }
}
