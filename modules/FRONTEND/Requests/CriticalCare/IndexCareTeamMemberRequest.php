<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexCareTeamMemberRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
