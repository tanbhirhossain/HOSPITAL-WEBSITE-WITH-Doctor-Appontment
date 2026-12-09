<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\HealthPackageRepositoryInterface;
use Modules\FRONTEND\Models\HealthPackage;

class HealthPackageRepository extends BaseRepository implements HealthPackageRepositoryInterface
{
    /** @var class-string<HealthPackage> */
    protected string $modelClass = HealthPackage::class;

    protected array $searchable = ['title', 'summary'];

    protected array $sortable = ['id', 'title', 'sort_order', 'is_featured', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
        'is_featured' => 'is_featured',
    ];
}
