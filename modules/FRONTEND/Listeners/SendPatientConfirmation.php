<?php

namespace Modules\FRONTEND\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\FRONTEND\Events\HomeCollectionConfirmed;
use Modules\FRONTEND\Notifications\HomeCollectionConfirmed as HomeCollectionConfirmedNotification;
use Modules\FRONTEND\Services\HomeCollectionNotifier;

/**
 * Tells the patient their visit is confirmed.
 *
 * Only ever reached through the HomeCollectionConfirmed event, so no
 * other code path can accidentally notify a patient whose request has
 * not been approved.
 */
class SendPatientConfirmation implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly HomeCollectionNotifier $notifier,
    ) {}

    public function handle(HomeCollectionConfirmed $event): void
    {
        $request = $event->request;

        $this->notifier->sendToPatient(
            new HomeCollectionConfirmedNotification($request),
            sprintf(
                'AMZ: your home sample collection %s is confirmed for %s, %s. Our phlebotomist will call before arriving. Hotline %s.',
                $request->reference(),
                $request->preferred_date?->format('d M'),
                $request->slotLabel(),
                config('home_collection.hotline', '10699'),
            ),
            $request,
        );
    }
}
