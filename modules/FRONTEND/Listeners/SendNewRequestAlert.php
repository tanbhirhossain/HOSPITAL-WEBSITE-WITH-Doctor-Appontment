<?php

namespace Modules\FRONTEND\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\FRONTEND\Events\HomeCollectionRequested;
use Modules\FRONTEND\Notifications\NewHomeCollectionRequest;
use Modules\FRONTEND\Services\HomeCollectionNotifier;

/**
 * Tells the front desk that a request has arrived, by email and by text.
 *
 * Queued so a slow SMTP host cannot delay the patient's success page — the
 * row is already committed, and the page should not wait on a mail server.
 * `afterCommit` keeps it from firing for a transaction that rolls back.
 */
class SendNewRequestAlert implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(
        private readonly HomeCollectionNotifier $notifier,
    ) {}

    public function handle(HomeCollectionRequested $event): void
    {
        $request = $event->request;

        $this->notifier->sendToInternal(
            new NewHomeCollectionRequest($request),
            sprintf(
                'New home collection %s: %s, %s %s. Call %s.',
                $request->reference(),
                $request->name,
                $request->preferred_date?->format('d M'),
                $request->slotLabel(),
                $request->phone,
            ),
            $request,
        );
    }
}
