<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\TestimonialRepositoryInterface;
use Modules\FRONTEND\Models\Testimonial;

class TestimonialRepository extends BaseRepository implements TestimonialRepositoryInterface
{
    /** @var class-string<Testimonial> */
    protected string $modelClass = Testimonial::class;

    protected array $searchable = ['patient_name', 'role', 'quote'];

    protected array $sortable = ['id', 'patient_name', 'rating', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
    ];
}
