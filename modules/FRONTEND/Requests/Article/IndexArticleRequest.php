<?php

namespace Modules\FRONTEND\Requests\Article;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexArticleRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.kind' => ['nullable', 'array'],
            'filters.kind.*' => ['string', 'in:news,blog'],
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
