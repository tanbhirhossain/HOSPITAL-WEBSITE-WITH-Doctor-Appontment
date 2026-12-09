<?php

namespace Modules\FRONTEND\Requests\Centre;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexCentreRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
