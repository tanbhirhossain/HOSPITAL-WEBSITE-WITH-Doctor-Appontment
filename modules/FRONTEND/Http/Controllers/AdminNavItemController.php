<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\NavItem;
use Modules\FRONTEND\Requests\NavItem\IndexNavItemRequest;
use Modules\FRONTEND\Requests\NavItem\StoreNavItemRequest;
use Modules\FRONTEND\Requests\NavItem\UpdateNavItemRequest;
use Modules\FRONTEND\Services\AdminNavItemService;

/** Admin CRUD for the public header mega menu. */
class AdminNavItemController extends Controller
{
    public function __construct(
        private readonly AdminNavItemService $service,
    ) {}

    public function index(IndexNavItemRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::NavItem/Admin/Index', [
            'items' => $this->service->toDataTable($paginator, fn (NavItem $item): array => [
                'id' => $item->id,
                'label' => $item->label,
                'label_bn' => $item->label_bn,
                'url' => $item->url,
                'mega_type' => $item->mega_type,
                'per_page' => $item->per_page,
                'description' => $item->description,
                'description_bn' => $item->description_bn,
                'sort_order' => $item->sort_order,
                'is_active' => (bool) $item->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreNavItemRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return back()->with('success', __('Menu item created.'));
    }

    public function update(UpdateNavItemRequest $request, NavItem $item): RedirectResponse
    {
        $this->service->update($item, $request->validated());

        return back()->with('success', __('Menu item updated.'));
    }

    public function destroy(NavItem $item): RedirectResponse
    {
        $this->service->delete($item);

        return back()->with('success', __('Menu item deleted.'));
    }
}
