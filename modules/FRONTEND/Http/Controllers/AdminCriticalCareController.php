<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Interfaces\SEOMetaDataRepositoryInterface;
use Modules\CORE\Models\SeoMetaData;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Models\CriticalCarePage;
use Modules\FRONTEND\Requests\CriticalCare\IndexCareUnitRequest;
use Modules\FRONTEND\Requests\CriticalCare\StoreCareUnitRequest;
use Modules\FRONTEND\Requests\CriticalCare\UpdateCareUnitRequest;
use Modules\FRONTEND\Requests\CriticalCare\UpdateCriticalCarePageRequest;
use Modules\FRONTEND\Support\PageContent;

/**
 * Admin for the critical-care listing page and each care unit.
 *
 * Images go through Spatie media. SEO is the shared morph. Writes are
 * picked up by the audit trail because both models are registered there.
 */
class AdminCriticalCareController extends Controller
{
    public function __construct(
        private readonly SEOMetaDataRepositoryInterface $seo,
    ) {}

    public function index(IndexCareUnitRequest $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'sort_order');
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';
        $perPage = (int) ($request->input('per_page') ?: 15);
        $active = data_get($request->input('filters'), 'is_active');

        $sortable = ['id', 'title', 'slug', 'sort_order', 'is_active', 'created_at'];
        if (! in_array($sort, $sortable, true)) {
            $sort = 'sort_order';
        }

        $paginator = CareUnit::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('short_description', 'like', "%{$search}%");
                });
            })
            ->when(is_array($active) && $active !== [], function ($query) use ($active): void {
                $query->whereIn('is_active', array_map(static fn ($value) => (int) (bool) $value, $active));
            })
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (CareUnit $unit): array => [
                'id' => $unit->id,
                'title' => $unit->title,
                'slug' => $unit->slug,
                'short_description' => $unit->short_description,
                'image' => $unit->cardImageUrl,
                'sort_order' => $unit->sort_order,
                'is_active' => (bool) $unit->is_active,
                'url' => $unit->slug ? route('critical-care.show', $unit->slug, false) : null,
                'edit_url' => '/admin/critical-care/'.$unit->id.'/edit',
            ]);

        return Inertia::render('FRONTEND::CriticalCare/Admin/Index', [
            'rows' => $paginator->toArray(),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
            'page_url' => '/admin/critical-care/page',
        ]);
    }

    public function editPage(): Response
    {
        $page = CriticalCarePage::query()->with('seo')->first() ?? new CriticalCarePage();

        return Inertia::render('FRONTEND::CriticalCare/Admin/Page', [
            'page' => $this->pagePayload($page),
        ]);
    }

    public function updatePage(UpdateCriticalCarePageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $seo = $data['seo'] ?? [];
        unset($data['seo'], $data['draft_token']);

        $page = CriticalCarePage::query()->first();
        if ($page) {
            $page->update($data);
        } else {
            $page = CriticalCarePage::query()->create($data);
        }

        MediaController::attachDraftMedia($page, $request->validated('draft_token'), MediaCollection::HERO);
        MediaController::fillUrlFromMedia($page, 'hero_image', MediaCollection::HERO);

        if (is_array($seo) && $seo !== []) {
            $this->seo->syncFor($page, $this->seoData($seo));
        }

        PageContent::forget();

        return back()->with('success', __('Critical care listing saved.'));
    }

    public function create(): Response
    {
        return Inertia::render('FRONTEND::CriticalCare/Admin/Edit', [
            'row' => $this->unitPayload(new CareUnit()),
        ]);
    }

    public function store(StoreCareUnitRequest $request): RedirectResponse
    {
        $unit = $this->persistUnit(new CareUnit(), $request->validated());

        MediaController::attachDraftMedia($unit, $request->validated('draft_token'), MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($unit, 'card_image', MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($unit, 'hero_image', MediaCollection::HERO);

        PageContent::forget();

        return redirect('/admin/critical-care/'.$unit->id.'/edit')
            ->with('success', __('Care unit created.'));
    }

    public function edit(CareUnit $unit): Response
    {
        return Inertia::render('FRONTEND::CriticalCare/Admin/Edit', [
            'row' => $this->unitPayload($unit),
        ]);
    }

    public function update(UpdateCareUnitRequest $request, CareUnit $unit): RedirectResponse
    {
        $this->persistUnit($unit, $request->validated());

        MediaController::attachDraftMedia($unit, $request->validated('draft_token'), MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($unit, 'card_image', MediaCollection::FEATURED);
        MediaController::fillUrlFromMedia($unit, 'hero_image', MediaCollection::HERO);

        PageContent::forget();

        return back()->with('success', __('Care unit saved.'));
    }

    public function destroy(CareUnit $unit): RedirectResponse
    {
        $unit->delete();

        PageContent::forget();

        return back()->with('success', __('Care unit deleted.'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistUnit(CareUnit $unit, array $data): CareUnit
    {
        $seo = $data['seo'] ?? [];
        unset($data['seo'], $data['draft_token']);

        $data['is_active'] = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $data['gallery_visible'] = filter_var($data['gallery_visible'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if (! Schema::hasColumn('care_units', 'gallery_visible')) {
            unset($data['gallery_visible']);
        }

        $unit->fill($data);
        $unit->save();

        if (is_array($seo) && $seo !== []) {
            $this->seo->syncFor($unit, $this->seoData($seo));
        }

        return $unit;
    }

    /**
     * @return array<string, mixed>
     */
    private function pagePayload(CriticalCarePage $page): array
    {
        return [
            'id' => $page->id,
            'hero_tagline' => $page->hero_tagline,
            'hero_title' => $page->hero_title,
            'hero_description' => $page->hero_description,
            'hero_image' => $page->hero_image,
            'hero_image_url' => $page->exists ? $page->heroImageUrl : null,
            'hero_gallery' => is_array($page->hero_gallery) ? $page->hero_gallery : [],
            'hero_badge_title' => $page->hero_badge_title,
            'hero_badge_subtitle' => $page->hero_badge_subtitle,
            'hero_pills' => is_array($page->hero_pills) ? $page->hero_pills : [],
            'hero_highlights' => is_array($page->hero_highlights) ? $page->hero_highlights : [],
            'features_tagline' => $page->features_tagline,
            'features_title' => $page->features_title,
            'features_description' => $page->features_description,
            'feature_cards' => is_array($page->feature_cards) ? $page->feature_cards : [],
            'units_tagline' => $page->units_tagline,
            'units_title' => $page->units_title,
            'units_description' => $page->units_description,
            'journey_tagline' => $page->journey_tagline,
            'journey_title' => $page->journey_title,
            'journey_description' => $page->journey_description,
            'journey_steps' => is_array($page->journey_steps) ? $page->journey_steps : [],
            'emergency_banner_title' => $page->emergency_banner_title,
            'emergency_banner_phone' => $page->emergency_banner_phone,
            'footer_cta_title' => $page->footer_cta_title,
            'footer_cta_description' => $page->footer_cta_description,
            'footer_cta_primary_btn_text' => $page->footer_cta_primary_btn_text,
            'footer_cta_primary_btn_link' => $page->footer_cta_primary_btn_link,
            'translations' => is_array($page->translations) ? $page->translations : [],
            'seo' => $this->seoPayload($page->exists ? $page->seo : null),
        ];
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
            'short_description' => $unit->short_description,
            'card_image' => $unit->card_image,
            'card_image_url' => $unit->exists ? $unit->cardImageUrl : null,
            'hero_title' => $unit->hero_title,
            'hero_description' => $unit->hero_description,
            'hero_image' => $unit->hero_image,
            'hero_image_url' => $unit->exists ? $unit->heroImageUrl : null,
            'hero_badge_title' => $unit->hero_badge_title,
            'hero_badge_subtitle' => $unit->hero_badge_subtitle,
            'hero_pills' => is_array($unit->hero_pills) ? $unit->hero_pills : [],
            'overview_tagline' => $unit->overview_tagline,
            'overview_quote' => $unit->overview_quote,
            'overview_content' => $unit->overview_content,
            'overview_banner_image' => $unit->overview_banner_image,
            'overview_banner_url' => $unit->exists ? $unit->overviewBannerUrl : null,
            'overview_banner_title' => $unit->overview_banner_title,
            'overview_highlights' => is_array($unit->overview_highlights) ? $unit->overview_highlights : [],
            'feature_cards' => is_array($unit->feature_cards) ? $unit->feature_cards : [],
            'process_tagline' => $unit->process_tagline,
            'process_title' => $unit->process_title,
            'process_steps' => is_array($unit->process_steps) ? $unit->process_steps : [],
            'team_section_title' => $unit->team_section_title,
            'team_badge_text' => $unit->team_badge_text,
            'team_roles' => is_array($unit->team_roles) ? $unit->team_roles : [],
            'gallery' => is_array($unit->gallery) ? $unit->gallery : [],
            'gallery_visible' => (bool) ($unit->gallery_visible ?? false),
            'assistance_title' => $unit->assistance_title,
            'assistance_image' => $unit->assistance_image,
            'assistance_image_url' => $unit->exists ? $unit->assistanceImageUrl : null,
            'assistances' => is_array($unit->assistances) ? $unit->assistances : [],
            'faq_title' => $unit->faq_title,
            'faqs' => is_array($unit->faqs) ? $unit->faqs : [],
            'cta_title' => $unit->cta_title,
            'cta_description' => $unit->cta_description,
            'sort_order' => $unit->sort_order ?? 0,
            'is_active' => $unit->exists ? (bool) $unit->is_active : true,
            'translations' => is_array($unit->translations) ? $unit->translations : [],
            'url' => $unit->exists && $unit->slug
                ? route('critical-care.show', $unit->slug, false)
                : null,
            'seo' => $this->seoPayload($unit->exists ? $unit->seo : null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function seoPayload(?SeoMetaData $seo): array
    {
        return [
            'meta_title' => $seo?->meta_title ?? '',
            'meta_description' => $seo?->meta_description ?? '',
            'meta_keywords' => $seo?->meta_keywords ?? '',
            'canonical_url' => $seo?->canonical_url ?? '',
            'robots' => $seo?->robots ?? 'index, follow',
            'og_title' => $seo?->og_title ?? '',
            'og_description' => $seo?->og_description ?? '',
            'og_image' => $seo?->og_image ?? '',
            'og_type' => $seo?->og_type ?? 'website',
            'twitter_card' => $seo?->twitter_card ?? 'summary_large_image',
            'twitter_title' => $seo?->twitter_title ?? '',
            'twitter_description' => $seo?->twitter_description ?? '',
            'twitter_image' => $seo?->twitter_image ?? '',
            'schema_json' => is_array($seo?->schema_json) ? json_encode($seo->schema_json) : (string) ($seo?->schema_json ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>
     */
    private function seoData(array $seo): array
    {
        if (isset($seo['schema_json']) && is_string($seo['schema_json']) && $seo['schema_json'] !== '') {
            $decoded = json_decode($seo['schema_json'], true);
            $seo['schema_json'] = is_array($decoded) ? $decoded : null;
        }

        return $seo;
    }
}
