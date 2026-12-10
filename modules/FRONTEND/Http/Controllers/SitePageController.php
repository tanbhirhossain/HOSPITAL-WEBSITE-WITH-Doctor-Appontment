<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Support\PageContent;

/**
 * The footer-linked content pages that were specified in §8 of the content
 * document but had no route. Each one is driven entirely by `page_sections`
 * rows keyed `{page}.{section}`, so the admin already edits them.
 */
class SitePageController extends Controller
{
    /**
     * §8.2–§8.10 service pages rendered by the shared `ServicePage` view.
     *
     * @var array<string, string>
     */
    private const SERVICES = [
        'diagnostics' => 'Diagnostics & Lab',
        'home-sample-collection' => 'Home Sample Collection',
        'online-report' => 'Online Report',
        'blood-bank' => 'Blood Bank',
        'dialysis' => 'Dialysis',
        'cath-lab' => 'Cath Lab',
        'operation-theatres' => 'Operation Theatres',
        'pharmacy' => 'Pharmacy',
        'ambulance' => 'Ambulance',
    ];

    /**
     * Shared chrome the pages need (hotline, email, address).
     *
     * @return array<string, mixed>
     */
    private function siteContact(): array
    {
        return [
            'hotline' => PageContent::setting('hotline.number', '10699'),
            'email' => PageContent::setting('email', 'info@amzhospitalbd.com'),
            'address' => PageContent::setting('address')
                ?: 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212',
            'map_embed_url' => PageContent::setting('map.embed_url', ''),
        ];
    }

    public function contact(): Response
    {
        return Inertia::render('FRONTEND::Contact', [
            'copy' => PageContent::copy('contact'),
            'contact' => $this->siteContact(),
        ]);
    }

    public function bedCharges(): Response
    {
        return Inertia::render('FRONTEND::BedCharges', [
            'copy' => PageContent::copy('bedcharges'),
            'contact' => $this->siteContact(),
        ]);
    }

    public function services(): Response
    {
        return Inertia::render('FRONTEND::Services', [
            'copy' => PageContent::copy('services'),
            'contact' => $this->siteContact(),
        ]);
    }

    public function service(string $key): Response
    {
        abort_unless(isset(self::SERVICES[$key]), 404);

        return Inertia::render('FRONTEND::ServicePage', [
            'copy' => PageContent::copy('service.'.$key),
            'page' => ['key' => $key, 'label' => self::SERVICES[$key]],
            'contact' => $this->siteContact(),
        ]);
    }
}
