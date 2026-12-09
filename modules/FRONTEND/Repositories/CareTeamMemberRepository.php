<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\CareTeamMemberRepositoryInterface;
use Modules\FRONTEND\Models\CareTeamMember;

class CareTeamMemberRepository extends BaseRepository implements CareTeamMemberRepositoryInterface
{
    /** @var class-string<CareTeamMember> */
    protected string $modelClass = CareTeamMember::class;

    protected array $searchable = ['name', 'role', 'qualification'];

    protected array $sortable = ['id', 'name', 'role', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
        'care_team_id' => 'care_team_id',
    ];

    protected array $with = ['media'];
}
