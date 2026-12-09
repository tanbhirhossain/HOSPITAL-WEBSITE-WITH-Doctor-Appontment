<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Requests\CriticalCare\IndexCareTeamRequest;
use Modules\FRONTEND\Requests\CriticalCare\StoreCareTeamRequest;
use Modules\FRONTEND\Requests\CriticalCare\UpdateCareTeamRequest;
use Modules\FRONTEND\Services\AdminCareTeamService;
use Modules\FRONTEND\Support\CareUnitPresenter;

/** Admin CRUD for the named teams that belong to one care unit. */
class AdminCareTeamController extends Controller
{
    public function __construct(
        private readonly AdminCareTeamService $teams,
    ) {}

    public function index(IndexCareTeamRequest $request, CareUnit $unit): Response
    {
        $paginator = $this->teams->paginateForUnit($unit, $this->teams->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::CriticalCare/Admin/Teams', [
            'unit' => $this->unitPayload($unit),
            'teams' => $this->teams->toDataTable($paginator, fn (CareTeam $team): array => [
                'id' => $team->id,
                'title' => $team->title,
                'slug' => $team->slug,
                'lead' => $team->lead,
                'initials' => $team->initials(),
                'action_label' => $team->action_label,
                'sort_order' => $team->sort_order,
                'is_active' => (bool) $team->is_active,
                'members_count' => $team->members->count(),
                'public_url' => CareUnitPresenter::teamUrl($unit->slug, $team->slug),
                'members_url' => '/admin/critical-care/'.$unit->id.'/teams/'.$team->id.'/members',
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreCareTeamRequest $request, CareUnit $unit): RedirectResponse
    {
        $this->teams->createForUnit($unit, $request->validated());

        return back()->with('success', __('Team created.'));
    }

    public function update(UpdateCareTeamRequest $request, CareUnit $unit, CareTeam $team): RedirectResponse
    {
        $this->assertBelongs($unit, $team);
        $this->teams->update($team, $request->validated());

        return back()->with('success', __('Team saved.'));
    }

    public function destroy(CareUnit $unit, CareTeam $team): RedirectResponse
    {
        $this->assertBelongs($unit, $team);
        $this->teams->delete($team);

        return back()->with('success', __('Team deleted.'));
    }

    private function assertBelongs(CareUnit $unit, CareTeam $team): void
    {
        abort_unless($team->care_unit_id === $unit->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function unitPayload(CareUnit $unit): array
    {
        return [
            'id' => $unit->id,
            'title' => $unit->title,
            'slug' => $unit->slug,
            'edit_url' => '/admin/critical-care/'.$unit->id.'/edit',
            'public_url' => CareUnitPresenter::unitUrl($unit->slug),
        ];
    }
}
