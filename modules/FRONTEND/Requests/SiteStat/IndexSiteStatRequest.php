<?php

namespace Modules\FRONTEND\Requests\SiteStat;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexSiteStatRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
