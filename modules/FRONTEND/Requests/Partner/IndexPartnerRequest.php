<?php

namespace Modules\FRONTEND\Requests\Partner;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexPartnerRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
