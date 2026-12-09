<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Modules\CORE\Support\Data\DataTableQuery;
use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\CareTeamRepositoryInterface;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareUnit;

/** Admin writes for a care unit's named teams. */
class AdminCareTeamService extends BaseService
{
    public function __construct(CareTeamRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    public function paginateForUnit(CareUnit $unit, DataTableQuery $query): LengthAwarePaginator
    {
        return $this->paginate($this->scoped($query, ['care_unit_id' => $unit->id]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createForUnit(CareUnit $unit, array $data): CareTeam
    {
        $data['care_unit_id'] = $unit->id;

        /** @var CareTeam $team */
        $team = $this->create($data);

        return $team;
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

        if (blank($data['slug'] ?? null) && filled($data['title'] ?? null)) {
            $data['slug'] = Str::slug((string) $data['title']);
        }

        if (blank($data['initials'] ?? null) && filled($data['title'] ?? null)) {
            $data['initials'] = strtoupper(substr((string) $data['title'], 0, 2));
        }

        return $data;
    }
}
