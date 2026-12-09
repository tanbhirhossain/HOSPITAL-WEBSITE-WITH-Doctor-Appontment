<?php

namespace Modules\FRONTEND\Requests\EmergencyService;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexEmergencyServiceRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
