<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Models\CriticalCarePage;
use Modules\FRONTEND\Support\CareUnitPresenter;
use Modules\FRONTEND\Support\CriticalCarePagePresenter;
use Modules\FRONTEND\Support\PageContent;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The /critical-care listing and each unit page (ICU, CCU, …).
 *
 * Copy comes from `critical_care_pages` + `care_units`. Unit pages live
 * under `/critical-care/{slug}` (`/icu` redirects to `/critical-care/icu`).
 */
class CriticalCareController extends Controller
{
    public function index(): Response
    {
        $page = PageContent::tableReady('critical_care_pages')
            ? CriticalCarePage::query()->with('seo')->first()
            : null;

        $listing = $page
            ? CriticalCarePagePresenter::listing($page)
            : ['copy' => PageContent::copy('critical'), 'moments' => [], 'steps' => [], 'seo' => []];

        return Inertia::render('FRONTEND::CriticalCare', [
            'moments' => $listing['moments'],
            'levels' => CriticalCarePagePresenter::units(),
            'steps' => $listing['steps'],
            'hotline' => $page?->emergency_banner_phone ?: PageContent::setting('hotline.number', '10699'),
            'copy' => $listing['copy'] ?: PageContent::copy('critical'),
            'seo' => $listing['seo'],
        ]);
    }

    public function show(Request $request, ?string $slug = null): Response|HttpResponse
    {
        $slug = $slug ?: 'icu';

        $unit = null;
        if (PageContent::tableReady('care_units')) {
            $unit = CareUnit::query()
                ->with([
                    'seo',
                    'teams' => static fn ($query) => $query->active()->ordered(),
                    'teams.members' => static fn ($query) => $query->active()->ordered(),
                    'teams.members.media',
                ])
                ->active()
                ->where('slug', $slug)
                ->first();
        }

        if ($unit === null) {
            return Inertia::render('FRONTEND::CriticalCare/Show', [
                'unit' => null,
                'hotline' => PageContent::setting('hotline.number', '10699'),
                'copy' => PageContent::copy('critical_single'),
                'seo' => [],
            ])->toResponse($request)->setStatusCode(HttpResponse::HTTP_NOT_FOUND);
        }

        $copy = PageContent::copy('critical_single');
        if (filled($unit->faq_title)) {
            $copy['faq']['title'] = $unit->faq_title;
        }

        $orderedUnits = CareUnit::query()
            ->active()
            ->ordered()
            ->get(['id', 'slug', 'title', 'sort_order'])
            ->values();
        $position = $orderedUnits->search(fn (CareUnit $candidate): bool => (string) $candidate->getKey() === (string) $unit->getKey());
        $previousUnit = $position !== false && $position > 0 ? $orderedUnits->get($position - 1) : null;
        $nextUnit = $position !== false && $position < $orderedUnits->count() - 1 ? $orderedUnits->get($position + 1) : null;
        $navigation = [
            'previous' => $previousUnit ? [
                'title' => $previousUnit->title,
                'url' => CareUnitPresenter::unitUrl($previousUnit->slug),
            ] : null,
            'next' => $nextUnit ? [
                'title' => $nextUnit->title,
                'url' => CareUnitPresenter::unitUrl($nextUnit->slug),
            ] : null,
        ];

        return Inertia::render('FRONTEND::CriticalCare/Show', [
            'unit' => CareUnitPresenter::page($unit),
            'navigation' => $navigation,
            'hotline' => PageContent::setting('hotline.number', '10699'),
            'copy' => $copy,
            'seo' => CriticalCarePagePresenter::seo($unit),
        ]);
    }

    public function team(Request $request, string $slug, string $team): Response|HttpResponse
    {
        $unit = null;
        if (PageContent::tableReady('care_units')) {
            $unit = CareUnit::query()
                ->with([
                    'teams' => static fn ($query) => $query->active()->ordered(),
                    'teams.members' => static fn ($query) => $query->active()->ordered(),
                    'teams.members.media',
                ])
                ->active()
                ->where('slug', $slug)
                ->first();
        }

        $group = $unit ? CareUnitPresenter::teamPage($unit, $team) : null;
        if ($unit === null || $group === null) {
            return Inertia::render('FRONTEND::CriticalCare/Team', [
                'unit' => $unit ? [
                    'title' => $unit->title,
                    'slug' => $unit->slug,
                    'url' => CareUnitPresenter::unitUrl($unit->slug),
                ] : null,
                'group' => null,
                'hotline' => PageContent::setting('hotline.number', '10699'),
            ])->toResponse($request)->setStatusCode(HttpResponse::HTTP_NOT_FOUND);
        }

        return Inertia::render('FRONTEND::CriticalCare/Team', [
            'unit' => [
                'title' => $unit->title,
                'slug' => $unit->slug,
                'url' => CareUnitPresenter::unitUrl($unit->slug),
            ],
            'group' => $group,
            'hotline' => PageContent::setting('hotline.number', '10699'),
        ]);
    }
}
