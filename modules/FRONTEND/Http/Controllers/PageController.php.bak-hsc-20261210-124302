<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\EmergencyService;
use Modules\FRONTEND\Services\HomePageService;
use Modules\FRONTEND\Support\PageContent;

/**
 * Static-ish marketing pages. Their copy still comes from the database —
 * only the layout is fixed.
 */
class PageController extends Controller
{
    public function about(HomePageService $service): Response
    {
        return Inertia::render('FRONTEND::About', [
            'section' => PageContent::sectionOrEmpty('corporate'),
            'copy' => PageContent::copy('about'),
            'stats' => $service->stats(),
            'partners' => $service->partners(),
            'testimonials' => $service->testimonials(),
            'mapEmbedUrl' => PageContent::setting('map.embed_url'),
            'hotline' => PageContent::setting('hotline.number', '10699'),
        ]);
    }

    public function appointmentsGuide(): Response
    {
        return Inertia::render('FRONTEND::About', [
            'section' => PageContent::sectionOrEmpty('appointments_guide'),
            'stats' => [],
            'partners' => [],
            'testimonials' => [],
            'mapEmbedUrl' => null,
            'hotline' => PageContent::setting('hotline.number', '10699'),
        ]);
    }

    public function emergency(): Response
    {
        $services = PageContent::tableReady('emergency_services')
            ? EmergencyService::query()
                ->active()
                ->ordered()
                ->get()
                ->map(fn (EmergencyService $service): array => [
                    'id' => $service->id,
                    'kicker' => $service->kicker,
                    'title' => $service->title,
                    'phone' => $service->phone,
                    'summary' => $service->summary,
                    'image' => $service->image,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('FRONTEND::Emergency', [
            'services' => $services,
            'copy' => PageContent::copy('emergency'),
            'hotline' => PageContent::setting('hotline.number', '10699'),
        ]);
    }
}
