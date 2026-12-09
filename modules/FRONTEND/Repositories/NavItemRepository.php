<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\NavItemRepositoryInterface;
use Modules\FRONTEND\Models\NavItem;

class NavItemRepository extends BaseRepository implements NavItemRepositoryInterface
{
    /** @var class-string<NavItem> */
    protected string $modelClass = NavItem::class;

    protected array $searchable = ['label', 'label_bn', 'url'];

    protected array $sortable = ['id', 'label', 'mega_type', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
        'mega_type' => 'mega_type',
    ];
}
