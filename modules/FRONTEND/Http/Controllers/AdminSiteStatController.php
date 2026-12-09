<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\SiteStat;
use Modules\FRONTEND\Requests\SiteStat\IndexSiteStatRequest;
use Modules\FRONTEND\Requests\SiteStat\StoreSiteStatRequest;
use Modules\FRONTEND\Requests\SiteStat\UpdateSiteStatRequest;
use Modules\FRONTEND\Services\AdminSiteStatService;

/** Admin CRUD for the homepage statistics counters. */
class AdminSiteStatController extends Controller
{
    public function __construct(
        private readonly AdminSiteStatService $service,
    ) {}

    public function index(IndexSiteStatRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::SiteStat/Admin/Index', [
            'stats' => $this->service->toDataTable($paginator, fn (SiteStat $stat): array => [
                'id' => $stat->id,
                'label' => $stat->label,
                'value' => $stat->value,
                'sort_order' => $stat->sort_order,
                'is_active' => (bool) $stat->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreSiteStatRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return back()->with('success', __('Statistic created.'));
    }

    public function update(UpdateSiteStatRequest $request, SiteStat $siteStat): RedirectResponse
    {
        $this->service->update($siteStat, $request->validated());

        return back()->with('success', __('Statistic updated.'));
    }

    public function destroy(SiteStat $siteStat): RedirectResponse
    {
        $this->service->delete($siteStat);

        return back()->with('success', __('Statistic deleted.'));
    }
}
