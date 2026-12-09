<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareTeamMember;
use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Requests\CriticalCare\IndexCareTeamMemberRequest;
use Modules\FRONTEND\Requests\CriticalCare\StoreCareTeamMemberRequest;
use Modules\FRONTEND\Requests\CriticalCare\UpdateCareTeamMemberRequest;
use Modules\FRONTEND\Services\AdminCareTeamMemberService;
use Modules\FRONTEND\Support\CareUnitPresenter;

/** Admin CRUD for people on one care unit team. Photos go through Spatie. */
class AdminCareTeamMemberController extends Controller
{
    public function __construct(
        private readonly AdminCareTeamMemberService $members,
    ) {}

    public function index(IndexCareTeamMemberRequest $request, CareUnit $unit, CareTeam $team): Response
    {
        $this->assertBelongs($unit, $team);

        $paginator = $this->members->paginateForTeam(
            $team,
            $this->members->dataTableQuery($request, 'sort_order', 'asc'),
        );

        return Inertia::render('FRONTEND::CriticalCare/Admin/Members', [
            'unit' => [
                'id' => $unit->id,
                'title' => $unit->title,
                'slug' => $unit->slug,
                'teams_url' => '/admin/critical-care/'.$unit->id.'/teams',
                'edit_url' => '/admin/critical-care/'.$unit->id.'/edit',
            ],
            'team' => [
                'id' => $team->id,
                'title' => $team->title,
                'slug' => $team->slug,
                'public_url' => CareUnitPresenter::teamUrl($unit->slug, $team->slug),
            ],
            'members' => $this->members->toDataTable($paginator, fn (CareTeamMember $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'role' => $member->role,
                'qualification' => $member->qualification,
                'bio' => $member->bio,
                'photo' => $member->photoUrl,
                'sort_order' => $member->sort_order,
                'is_active' => (bool) $member->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreCareTeamMemberRequest $request, CareUnit $unit, CareTeam $team): RedirectResponse
    {
        $this->assertBelongs($unit, $team);

        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $member = $this->members->createForTeam($team, $data);
        MediaController::attachDraftMedia($member, $token, MediaCollection::PHOTO);

        return back()->with('success', __('Team member created.'));
    }

    public function update(
        UpdateCareTeamMemberRequest $request,
        CareUnit $unit,
        CareTeam $team,
        CareTeamMember $member,
    ): RedirectResponse {
        $this->assertBelongs($unit, $team, $member);

        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->members->update($member, $data);
        MediaController::attachDraftMedia($member, $token, MediaCollection::PHOTO);

        return back()->with('success', __('Team member saved.'));
    }

    public function destroy(CareUnit $unit, CareTeam $team, CareTeamMember $member): RedirectResponse
    {
        $this->assertBelongs($unit, $team, $member);
        $this->members->delete($member);

        return back()->with('success', __('Team member deleted.'));
    }

    private function assertBelongs(CareUnit $unit, CareTeam $team, ?CareTeamMember $member = null): void
    {
        abort_unless($team->care_unit_id === $unit->id, 404);

        if ($member !== null) {
            abort_unless($member->care_team_id === $team->id, 404);
        }
    }
}
