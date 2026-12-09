<?php

namespace Modules\SITE\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\SITE\Models\SocialLink;
use Modules\SITE\Requests\StoreSocialLinkRequest;
use Modules\SITE\Requests\UpdateSocialLinkRequest;
use Modules\SITE\Services\SocialLinkService;

/** Admin CRUD for the social profiles shown in the footer. */
class SocialLinkController extends Controller
{
    public function __construct(
        private readonly SocialLinkService $service,
    ) {}

    public function index(): Response
    {
        $links = $this->service->all();

        return Inertia::render('SITE::SocialLink/Index', [
            'links' => $links
                ->sortBy(['sort_order', 'id'])
                ->values()
                ->map(fn (SocialLink $link): array => [
                    'id' => $link->id,
                    'platform' => $link->platform,
                    'label' => $link->label,
                    'display_label' => $link->displayLabel(),
                    'glyph' => $link->glyph(),
                    'url' => $link->url,
                    'sort_order' => $link->sort_order,
                    'is_active' => (bool) $link->is_active,
                ])
                ->all(),
            'platforms' => SocialLink::PLATFORMS,
            'available' => $this->service->availablePlatforms(),
        ]);
    }

    public function store(StoreSocialLinkRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return back()->with('success', __('Social link added.'));
    }

    public function update(UpdateSocialLinkRequest $request, SocialLink $socialLink): RedirectResponse
    {
        $this->service->update($socialLink, $request->validated());

        return back()->with('success', __('Social link updated.'));
    }

    public function destroy(SocialLink $socialLink): RedirectResponse
    {
        $this->service->delete($socialLink);

        return back()->with('success', __('Social link removed.'));
    }

    public function toggle(SocialLink $socialLink): RedirectResponse
    {
        $this->service->update($socialLink, ['is_active' => ! $socialLink->is_active]);

        return back()->with('success', __('Social link visibility updated.'));
    }
}
