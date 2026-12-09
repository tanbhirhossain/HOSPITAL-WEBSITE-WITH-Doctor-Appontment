<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Modules\CORE\Support\Http\Requests\DataTableRequest;
use Modules\FRONTEND\Models\CriticalCareContent;

class IndexCriticalCareRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.type' => ['nullable', 'array'],
            'filters.type.*' => ['string', 'in:'.implode(',', CriticalCareContent::TYPES)],
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
