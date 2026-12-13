<?php

namespace Modules\FRONTEND\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Exceptions\HomeCollectionException;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Requests\StoreHomeCollectionRequest;
use Modules\FRONTEND\Services\HomeCollectionService;
use Modules\FRONTEND\Support\HomeCollectionPresenter;

/**
 * The public home sample collection form.
 *
 * `index` renders the page; `store` takes the submission. Both are public —
 * this is a request, not a booking, so no account is involved.
 */
class HomeCollectionController extends \App\Http\Controllers\Controller
{
    public function __construct(
        private readonly HomeCollectionService $service,
        private readonly HomeCollectionPresenter $presenter,
    ) {}

    public function index(): Response
    {
        return Inertia::render('FRONTEND::HomeCollection', [
            'options' => [
                'slots' => collect(HomeCollection::SLOTS)
                    ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all(),
                'testTypes' => collect(HomeCollection::TEST_TYPES)
                    ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all(),
                'minDate' => now()->toDateString(),
                'maxDate' => now()->addDays((int) config('home_collection.max_days_ahead', 30))->toDateString(),
            ],
            'copy' => \Modules\FRONTEND\Support\PageContent::copy('home_collection'),
            'contact' => [
                'hotline' => \Modules\FRONTEND\Support\PageContent::setting('hotline.number', '10699'),
                'email' => \Modules\FRONTEND\Support\PageContent::setting('email', 'info@amzhospitalbd.com'),
            ],
        ]);
    }

    /**
     * Store the request.
     *
     * Redirects back with a flash payload rather than a 201: the form is a
     * full page, and the success panel is rendered from the flash so a
     * refresh cannot resubmit. The reference is included because that is
     * the one thing the patient needs to keep.
     */
    public function store(StoreHomeCollectionRequest $request): RedirectResponse
    {
        $record = $this->service->create($request->payload());

        return back()->with('home_collection_request', [
            'reference' => $record->reference(),
            'name' => $record->name,
            'date' => $record->preferred_date?->format('D, d M Y'),
            'slot' => $record->slotLabel(),
            'phone' => $record->phone,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Hospital side
    |--------------------------------------------------------------------------
    */

    public function adminIndex(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        $paginator = $this->service->paginate($filters, (int) $request->integer('per_page', 20) ?: 20);

        return Inertia::render('FRONTEND::HomeCollection/Admin', [
            'requests' => [
                ...$paginator->toArray(),
                'data' => collect($paginator->items())->map(fn (HomeCollection $r): array => $this->presenter->row($r))->all(),
            ],
            'counts' => $this->service->counts(),
            'filters' => $filters,
            'statuses' => collect(HomeCollection::statusLabels())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ]);
    }

    public function confirm(HomeCollection $homeCollection): RedirectResponse
    {
        return $this->apply($homeCollection, 'confirm', "Confirmed {$homeCollection->reference()}.");
    }

    public function complete(HomeCollection $homeCollection): RedirectResponse
    {
        return $this->apply($homeCollection, 'complete', "Marked {$homeCollection->reference()} as completed.");
    }

    public function cancel(HomeCollection $homeCollection): RedirectResponse
    {
        return $this->apply($homeCollection, 'cancel', "Cancelled {$homeCollection->reference()}.");
    }

    public function reject(Request $request, HomeCollection $homeCollection): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Tell the patient why the visit cannot happen.',
        ]);

        return $this->apply(
            $homeCollection,
            'reject',
            "Rejected {$homeCollection->reference()}.",
            ['reason' => $validated['reason']],
        );
    }

    /**
     * Run a named transition and report either outcome the same way, so a
     * guard failure reads as a message rather than a 500.
     *
     * @param  array<string, mixed>  $context
     */
    private function apply(HomeCollection $request, string $transition, string $message, array $context = []): RedirectResponse
    {
        try {
            $this->service->transition($request, $transition, $context, auth()->id());
        } catch (HomeCollectionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /** Re-send the hospital alert, for when the first one bounced. */
    public function renotify(HomeCollection $homeCollection): RedirectResponse
    {
        $this->service->announce($homeCollection);

        return back()->with('success', 'Alert re-sent to the front desk. Check the log if nothing arrives.');
    }
}
