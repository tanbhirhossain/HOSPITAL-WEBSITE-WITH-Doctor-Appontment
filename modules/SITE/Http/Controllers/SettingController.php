<?php

namespace Modules\SITE\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\SITE\Requests\UpdateSettingRequest;
use Modules\SITE\Services\SettingService;

/** Admin screen for the handful of site-wide strings. */
class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $service,
    ) {}

    public function index(): Response
    {
        return Inertia::render('SITE::Setting/Index', [
            'fields' => collect(SettingService::FIELDS)
                ->map(fn (array $meta, string $key): array => [
                    'key' => $key,
                    'label' => $meta[0],
                    'type' => $meta[1],
                    'hint' => $meta[2],
                ])
                ->values()
                ->all(),
            'values' => $this->service->values(),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $this->service->save($request->validated());

        return back()->with('success', __('Settings saved.'));
    }
}
