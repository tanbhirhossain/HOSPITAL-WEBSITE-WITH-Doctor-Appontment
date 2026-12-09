<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\HealthPackage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Public health-package listing and detail. */
class FrontHealthPackageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('FRONTEND::HealthPackage/Index', [
            'packages' => HealthPackage::query()
                ->active()
                ->ordered()
                ->get()
                ->map(fn (HealthPackage $package): array => $this->payload($package))
                ->values()
                ->all(),
        ]);
    }

    public function show(HealthPackage $healthPackage): Response
    {
        if (! $healthPackage->is_active) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('FRONTEND::HealthPackage/Show', [
            'package' => $this->payload($healthPackage),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(HealthPackage $package): array
    {
        return [
            'id' => $package->id,
            'title' => $package->title,
            'summary' => $package->summary,
            'icon' => $package->icon ?: 'stethoscope',
            'is_featured' => (bool) $package->is_featured,
            'link_url' => '/health-packages/'.$package->id,
            'prices' => [
                'weekly' => $package->priceFor('weekly'),
                'monthly' => $package->priceFor('monthly'),
                'yearly' => $package->priceFor('yearly'),
            ],
        ];
    }
}
