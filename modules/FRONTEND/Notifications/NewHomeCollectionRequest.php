<?php

namespace Modules\FRONTEND\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * Tells the hospital that a new home collection request has arrived.
 *
 * Goes to every address in `home_collection.notify_emails` and to the
 * site's own hotline number if one is configured for SMS. Sent by the
 * HomeCollectionService the moment the form is stored.
 */
class NewHomeCollectionRequest extends Notification
{
    use Queueable;

    public function __construct(
        private readonly HomeCollection $request,
    ) {}

    /**
     * Mail only. SMS is not a framework channel and is sent explicitly by
     * HomeCollectionNotifier behind the SmsGateway contract, so it can report honestly
     * whether a gateway accepted the message.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request;

        return (new MailMessage())
            ->subject("New home sample collection — {$r->reference()}")
            ->greeting('A new home collection request')
            ->line("**{$r->name}** has asked for a home sample collection.")
            ->line("**Reference:** {$r->reference()}")
            ->line("**Phone:** {$r->phone}".($r->email ? " · {$r->email}" : ''))
            ->line("**Age / sex:** ".($r->age ?: '—')." / ".($r->gender ?: '—'))
            ->line("**Address:** {$r->address}".($r->area ? ", {$r->area}" : '').", {$r->city}")
            ->line("**Preferred:** {$r->preferred_date?->format('D, d M Y')} · {$r->slotLabel()}")
            ->line("**Tests:** ".($r->test_type ? (HomeCollection::TEST_TYPES[$r->test_type] ?? $r->test_type) : 'Not specified'))
            ->when($r->notes, fn (MailMessage $m): MailMessage => $m->line("**Notes:** {$r->notes}"))
            ->action('Review the request', url('/admin/home-collections'))
            ->line('Confirm it once a phlebotomist is assigned — the patient is only told a visit is confirmed after that.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'home_collection_id' => $this->request->id,
            'reference' => $this->request->reference(),
            'name' => $this->request->name,
            'phone' => $this->request->phone,
            'preferred_date' => $this->request->preferred_date?->toDateString(),
            'preferred_slot' => $this->request->preferred_slot,
        ];
    }
}
