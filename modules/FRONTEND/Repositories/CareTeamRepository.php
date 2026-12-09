<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\CareTeamRepositoryInterface;
use Modules\FRONTEND\Models\CareTeam;

class CareTeamRepository extends BaseRepository implements CareTeamRepositoryInterface
{
    /** @var class-string<CareTeam> */
    protected string $modelClass = CareTeam::class;

    protected array $searchable = ['title', 'slug', 'lead'];

    protected array $sortable = ['id', 'title', 'slug', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
        'care_unit_id' => 'care_unit_id',
    ];

    protected array $with = ['members'];
}
