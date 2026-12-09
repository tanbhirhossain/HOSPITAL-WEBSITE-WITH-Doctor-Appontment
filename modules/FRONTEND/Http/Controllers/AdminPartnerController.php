<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\Partner;
use Modules\FRONTEND\Requests\Partner\IndexPartnerRequest;
use Modules\FRONTEND\Requests\Partner\StorePartnerRequest;
use Modules\FRONTEND\Requests\Partner\UpdatePartnerRequest;
use Modules\FRONTEND\Services\AdminPartnerService;

/** Admin CRUD for homepage corporate-client logos. */
class AdminPartnerController extends Controller
{
    public function __construct(
        private readonly AdminPartnerService $service,
    ) {}

    public function index(IndexPartnerRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::Partner/Admin/Index', [
            'partners' => $this->service->toDataTable($paginator, fn (Partner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'logo' => $partner->logo,
                'url' => $partner->url,
                'sort_order' => $partner->sort_order,
                'is_active' => (bool) $partner->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StorePartnerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);
        $data['logo'] = $data['logo'] ?? '';

        $partner = $this->service->create($data);
        MediaController::attachDraftMedia($partner, $token, MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($partner, 'logo', MediaCollection::FEATURED);

        return back()->with('success', __('Corporate client created.'));
    }

    public function update(UpdatePartnerRequest $request, Partner $partner): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->service->update($partner, $data);
        MediaController::attachDraftMedia($partner, $token, MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($partner, 'logo', MediaCollection::FEATURED);

        return back()->with('success', __('Corporate client updated.'));
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        $this->service->delete($partner);

        return back()->with('success', __('Corporate client deleted.'));
    }
}
