<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\SiteStatRepositoryInterface;
use Modules\FRONTEND\Models\SiteStat;

class SiteStatRepository extends BaseRepository implements SiteStatRepositoryInterface
{
    /** @var class-string<SiteStat> */
    protected string $modelClass = SiteStat::class;

    protected array $searchable = ['label', 'value'];

    protected array $sortable = ['id', 'label', 'value', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
    ];
}
