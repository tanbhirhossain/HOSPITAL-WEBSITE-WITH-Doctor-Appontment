<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\EmergencyServiceRepositoryInterface;
use Modules\FRONTEND\Models\EmergencyService;

class EmergencyServiceRepository extends BaseRepository implements EmergencyServiceRepositoryInterface
{
    /** @var class-string<EmergencyService> */
    protected string $modelClass = EmergencyService::class;

    protected array $searchable = ['title', 'kicker', 'phone', 'summary'];

    protected array $sortable = ['id', 'title', 'kicker', 'phone', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
    ];
}
