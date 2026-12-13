<?php

namespace Modules\FRONTEND\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * Tells the patient their home collection is confirmed.
 *
 * Sent only when a member of staff confirms the request — never on submit.
 * The reference and the collection window are repeated because this may be
 * the only message the patient keeps.
 */
class HomeCollectionConfirmed extends Notification
{
    use Queueable;

    public function __construct(
        private readonly HomeCollection $request,
    ) {}

    /** Mail only - the SMS leg is a queued listener, see HomeCollectionServiceProvider. */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request;

        return (new MailMessage())
            ->subject("Your home sample collection is confirmed — {$r->reference()}")
            ->greeting("Hello {$r->name},")
            ->line('Your home sample collection has been **confirmed**.')
            ->line("**Reference:** {$r->reference()}")
            ->line("**Date:** {$r->preferred_date?->format('D, d M Y')}")
            ->line("**Time:** {$r->slotLabel()}")
            ->line("**Address:** {$r->address}".($r->area ? ", {$r->area}" : '').", {$r->city}")
            ->line('Our phlebotomist will come to your address in that window. Please keep your phone reachable.')
            ->when(
                $r->admin_note,
                fn (MailMessage $m): MailMessage => $m->line("**From the hospital:** {$r->admin_note}"),
            )
            ->action('Call the hospital', 'tel:'.config('home_collection.hotline', '10699'))
            ->line('If you need to change the time, call us and quote your reference.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'home_collection_id' => $this->request->id,
            'reference' => $this->request->reference(),
            'status' => $this->request->status,
        ];
    }
}
