<?php

namespace Modules\FRONTEND\Requests\Testimonial;

use Modules\CORE\Support\Http\Requests\DataTableRequest;

class IndexTestimonialRequest extends DataTableRequest
{
    protected function filterRules(): array
    {
        return [
            'filters.is_active' => ['nullable', 'array'],
            'filters.is_active.*' => ['boolean'],
        ];
    }
}
