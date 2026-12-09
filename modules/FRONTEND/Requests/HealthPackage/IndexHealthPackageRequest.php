<?php

namespace Modules\FRONTEND\Requests\HealthPackage;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexHealthPackageRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
            'filters.is_featured' => ['nullable', 'array'],
            'filters.is_featured.*' => ['boolean'],
        ];
    }
}
