<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\CORE\Support\Data\DataTableQuery;
use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\CareTeamMemberRepositoryInterface;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareTeamMember;

/** Admin writes for people on a named care team. */
class AdminCareTeamMemberService extends BaseService
{
    public function __construct(CareTeamMemberRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    public function paginateForTeam(CareTeam $team, DataTableQuery $query): LengthAwarePaginator
    {
        return $this->paginate($this->scoped($query, ['care_team_id' => $team->id]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForTeam(CareTeam $team, array $data): CareTeamMember
    {
        $data['care_team_id'] = $team->id;

        /** @var CareTeamMember $member */
        $member = $this->create($data);

        return $member;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function scoped(DataTableQuery $query, array $extra): DataTableQuery
    {
        return new DataTableQuery(
            search: $query->search,
            searchable: $query->searchable,
            filters: array_merge($query->filters, $extra),
            sortBy: $query->sortBy,
            sortDirection: $query->sortDirection,
            perPage: $query->perPage,
            page: $query->page,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data): array
    {
        unset($data['draft_token']);

        $data['is_active'] = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
