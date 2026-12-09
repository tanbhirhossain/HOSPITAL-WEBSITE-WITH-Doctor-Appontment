<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\HealthPackage;
use Modules\FRONTEND\Requests\HealthPackage\IndexHealthPackageRequest;
use Modules\FRONTEND\Requests\HealthPackage\StoreHealthPackageRequest;
use Modules\FRONTEND\Requests\HealthPackage\UpdateHealthPackageRequest;
use Modules\FRONTEND\Services\AdminHealthPackageService;

/**
 * Admin CRUD for the homepage health-package cards.
 */
class AdminHealthPackageController extends Controller
{
    public function __construct(
        private readonly AdminHealthPackageService $service,
    ) {}

    public function index(IndexHealthPackageRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::HealthPackage/Admin/Index', [
            'packages' => $this->service->toDataTable($paginator, fn (HealthPackage $package): array => [
                'id' => $package->id,
                'title' => $package->title,
                'summary' => \Illuminate\Support\Str::limit((string) $package->summary, 80),
                'icon' => $package->icon,
                'weekly_price' => $package->weekly_price,
                'monthly_price' => $package->monthly_price,
                'yearly_price' => $package->yearly_price,
                'link_url' => $package->link_url,
                'is_featured' => (bool) $package->is_featured,
                'sort_order' => $package->sort_order,
                'is_active' => (bool) $package->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreHealthPackageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $package = $this->service->create($data);
        MediaController::attachDraftMedia($package, $token, MediaCollection::FEATURED);

        return back()->with('success', __('Health package created.'));
    }

    public function update(UpdateHealthPackageRequest $request, HealthPackage $package): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->service->update($package, $data);
        MediaController::attachDraftMedia($package, $token, MediaCollection::FEATURED);

        return back()->with('success', __('Health package updated.'));
    }

    public function destroy(HealthPackage $package): RedirectResponse
    {
        $this->service->delete($package);

        return back()->with('success', __('Health package deleted.'));
    }
}
