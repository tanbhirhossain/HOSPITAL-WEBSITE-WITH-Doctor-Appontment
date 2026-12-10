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

    /**
     * Home sample collection. Copy comes from `home_collection.*` page
     * sections; the request form posts to the appointment store so a
     * collection request lands in the same queue as any other booking.
     */
    public function homeCollection(): Response
    {
        return Inertia::render('FRONTEND::HomeCollection', [
            'copy' => PageContent::copy('home_collection'),
            'contact' => [
                'hotline' => PageContent::setting('hotline.number', '10699'),
                'email' => PageContent::setting('email', 'info@amzhospitalbd.com'),
                'address' => PageContent::setting('address')
                    ?: 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212',
            ],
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
