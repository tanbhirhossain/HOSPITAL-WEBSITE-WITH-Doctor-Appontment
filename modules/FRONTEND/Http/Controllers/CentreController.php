<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\CentreContent;
use Modules\FRONTEND\Requests\Centre\IndexCentreRequest;
use Modules\FRONTEND\Requests\Centre\StoreCentreRequest;
use Modules\FRONTEND\Requests\Centre\UpdateCentreRequest;
use Modules\FRONTEND\Support\CentrePageDefaults;
use Modules\FRONTEND\Support\PageContent;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\FRONTEND\Services\CentreService;

/**
 * Admin CRUD for centres of excellence.
 *
 * Centres have their own public pages, so the CRUD edits every field the
 * page renders rather than just the card fields.
 */
class CentreController extends Controller
{
    public function __construct(
        private readonly CentreService $service,
    ) {}

    public function index(IndexCentreRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::Centre/Index', [
            'centres' => $this->service->toDataTable($paginator, fn (Centre $centre): array => [
                'id' => $centre->id,
                'title' => $centre->title,
                'slug' => $centre->slug,
                'description' => $centre->description,
                'image' => $centre->image,
                'link_url' => $centre->link_url,
                'link_label' => $centre->link_label,
                'sort_order' => $centre->sort_order,
                'is_active' => (bool) $centre->is_active,
                'url' => $centre->slug ? route('centres.show', $centre->slug, false) : null,
                'edit_url' => '/admin/centres/'.$centre->id.'/edit',
                'created_at' => $centre->created_at?->toISOString(),
                'created_at_human' => $centre->created_at?->diffForHumans(),
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function edit(Centre $centre): Response
    {
        $contents = CentreContent::query()
            ->where('centre_id', $centre->id)
            ->ordered()
            ->get()
            ->map(fn (CentreContent $row): array => [
                'id' => $row->id,
                'type' => $row->type,
                'title' => $row->title,
                'body' => $row->body,
                'icon' => $row->icon,
                'image' => $row->image,
                'sort_order' => $row->sort_order,
                'is_active' => (bool) $row->is_active,
                'translations' => is_array($row->translations) ? $row->translations : [],
            ])
            ->values()
            ->all();

        return Inertia::render('FRONTEND::Centre/Admin/Edit', [
            'centre' => [
                'id' => $centre->id,
                'title' => $centre->title,
                'slug' => $centre->slug,
                'description' => $centre->description,
                'body' => $centre->body,
                'image' => $centre->image,
                'image_url' => $centre->imageUrl,
                'link_url' => $centre->link_url,
                'link_label' => $centre->link_label,
                'sort_order' => $centre->sort_order,
                'is_active' => (bool) $centre->is_active,
                'payload' => is_array($centre->payload) && $centre->payload !== []
                    ? $centre->payload
                    : CentrePageDefaults::payload(),
                'translations' => is_array($centre->translations) ? $centre->translations : [],
                'url' => $centre->slug ? route('centres.show', $centre->slug, false) : null,
            ],
            'contents' => $contents,
        ]);
    }

    public function store(StoreCentreRequest $request): RedirectResponse
    {
        $centre = $this->service->create($request->validated());

        // Files chosen on the create form, which had no id to attach to.
        MediaController::attachDraftMedia(
            $centre,
            $request->validated('draft_token'),
        );
        MediaController::fillUrlFromMedia($centre, 'image', \Modules\CORE\Support\MediaCollection::FEATURED);

        return back()->with('success', __('Centre created successfully.'));
    }

    public function update(UpdateCentreRequest $request, Centre $centre): RedirectResponse
    {
        $data = $request->validated();
        $contents = is_array($data['contents'] ?? null) ? $data['contents'] : [];
        unset($data['contents'], $data['draft_token']);

        $this->service->update($centre, $data);
        $this->syncContents($centre, $contents);

        MediaController::attachDraftMedia(
            $centre,
            $request->validated('draft_token'),
        );
        MediaController::fillUrlFromMedia($centre, 'image', \Modules\CORE\Support\MediaCollection::FEATURED);

        PageContent::forget();

        return back()->with('success', __('Centre updated successfully.'));
    }

    public function destroy(Centre $centre): RedirectResponse
    {
        $this->service->delete($centre);

        return back()->with('success', __('Centre deleted successfully.'));
    }

    /**
     * Replace this centre's page blocks. Kept on the controller so the
     * repository surface does not grow.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncContents(Centre $centre, array $rows): void
    {
        $keep = [];

        foreach (array_values($rows) as $index => $row) {
            if (! is_array($row) || blank($row['title'] ?? null)) {
                continue;
            }

            $type = (string) ($row['type'] ?? '');
            if (! in_array($type, CentreContent::TYPES, true)) {
                continue;
            }

            $payload = [
                'centre_id' => $centre->id,
                'type' => $type,
                'title' => $row['title'],
                'body' => $row['body'] ?? null,
                'icon' => $row['icon'] ?? null,
                'image' => $row['image'] ?? null,
                'sort_order' => (int) ($row['sort_order'] ?? $index),
                'is_active' => filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'translations' => $row['translations'] ?? null,
            ];

            $existing = ! empty($row['id'])
                ? CentreContent::query()->where('centre_id', $centre->id)->whereKey($row['id'])->first()
                : null;

            if ($existing) {
                $existing->update($payload);
                $keep[] = $existing->id;
                continue;
            }

            $keep[] = CentreContent::query()->create($payload)->id;
        }

        CentreContent::query()
            ->where('centre_id', $centre->id)
            ->whereNotIn('id', $keep === [] ? [0] : $keep)
            ->delete();
    }
}
