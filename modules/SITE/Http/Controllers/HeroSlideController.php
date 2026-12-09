<?php

namespace Modules\SITE\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Support\MediaCollection;
use Modules\SITE\Models\HeroSlide;
use Modules\SITE\Requests\StoreHeroSlideRequest;
use Modules\SITE\Requests\UpdateHeroSlideRequest;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\SITE\Services\HeroSlideService;

/** Admin CRUD for the homepage hero carousel. */
class HeroSlideController extends Controller
{
    public function __construct(
        private readonly HeroSlideService $service,
    ) {}

    public function index(): Response
    {
        // A small, fixed-order list: pagination would get in the way of
        // reordering, so the whole set is sent and sorted client-side.
        $slides = $this->service->all();

        return Inertia::render('SITE::HeroSlide/Index', [
            'slides' => $slides
                ->sortBy(['sort_order', 'id'])
                ->values()
                ->map(fn (HeroSlide $slide): array => [
                    'id' => $slide->id,
                    'title' => $slide->title,
                    'heading_title' => $slide->heading_title,
                    'highlight_text' => $slide->highlight_text,
                    'image' => $slide->image,
                    'alt_text' => $slide->alt_text,
                    'link_url' => $slide->link_url,
                    'sort_order' => $slide->sort_order,
                    'is_active' => (bool) $slide->is_active,
                ])
                ->all(),
        ]);
    }

    public function store(StoreHeroSlideRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] ??= $this->service->nextSortOrder();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $slide = $this->service->create($data);

        // An uploaded file overrides the URL field, so a slide can be
        // built entirely by choosing an image.
        MediaController::attachDraftMedia($slide, $token);
        if ($slide->fresh()->hasMedia(MediaCollection::FEATURED)) {
            $slide->update(['image' => $slide->getFirstMediaUrl(MediaCollection::FEATURED)]);
        }

        return back()->with('success', __('Slide added.'));
    }

    public function update(UpdateHeroSlideRequest $request, HeroSlide $slide): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->service->update($slide, $data);

        MediaController::attachDraftMedia($slide, $token);
        if ($slide->fresh()->hasMedia(MediaCollection::FEATURED)) {
            $slide->update(['image' => $slide->getFirstMediaUrl(MediaCollection::FEATURED)]);
        }

        return back()->with('success', __('Slide updated.'));
    }

    public function destroy(HeroSlide $slide): RedirectResponse
    {
        $this->service->delete($slide);

        return back()->with('success', __('Slide removed.'));
    }

    public function toggle(HeroSlide $slide): RedirectResponse
    {
        $this->service->update($slide, ['is_active' => ! $slide->is_active]);

        return back()->with('success', __('Slide visibility updated.'));
    }
}
