<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\PartnerRepositoryInterface;
use Modules\FRONTEND\Models\Partner;

class PartnerRepository extends BaseRepository implements PartnerRepositoryInterface
{
    /** @var class-string<Partner> */
    protected string $modelClass = Partner::class;

    protected array $searchable = ['name'];

    protected array $sortable = ['id', 'name', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
    ];
}
