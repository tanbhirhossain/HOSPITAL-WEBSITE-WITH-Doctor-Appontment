<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\EmergencyService;
use Modules\FRONTEND\Requests\EmergencyService\IndexEmergencyServiceRequest;
use Modules\FRONTEND\Requests\EmergencyService\StoreEmergencyServiceRequest;
use Modules\FRONTEND\Requests\EmergencyService\UpdateEmergencyServiceRequest;
use Modules\FRONTEND\Services\AdminEmergencyServiceService;

/** Admin CRUD for the public /emergency desks. */
class AdminEmergencyServiceController extends Controller
{
    public function __construct(
        private readonly AdminEmergencyServiceService $service,
    ) {}

    public function index(IndexEmergencyServiceRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::Emergency/Admin/Index', [
            'services' => $this->service->toDataTable($paginator, fn (EmergencyService $service): array => [
                'id' => $service->id,
                'kicker' => $service->kicker,
                'title' => $service->title,
                'phone' => $service->phone,
                'summary' => Str::limit((string) $service->summary, 80),
                'image' => $service->image,
                'sort_order' => $service->sort_order,
                'is_active' => (bool) $service->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreEmergencyServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $service = $this->service->create($data);
        MediaController::attachDraftMedia($service, $token, MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($service, 'image', MediaCollection::FEATURED);

        return back()->with('success', __('Emergency section created.'));
    }

    public function update(UpdateEmergencyServiceRequest $request, EmergencyService $emergencyService): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->service->update($emergencyService, $data);
        MediaController::attachDraftMedia($emergencyService, $token, MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($emergencyService, 'image', MediaCollection::FEATURED);

        return back()->with('success', __('Emergency section updated.'));
    }

    public function destroy(EmergencyService $emergencyService): RedirectResponse
    {
        $this->service->delete($emergencyService);

        return back()->with('success', __('Emergency section deleted.'));
    }
}
