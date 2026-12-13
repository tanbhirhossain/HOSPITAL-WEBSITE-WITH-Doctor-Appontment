<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Notifications\HomeCollectionConfirmed;
use Modules\FRONTEND\Notifications\NewHomeCollectionRequest;
use Modules\FRONTEND\Support\HomeCollectionRecipient;

/**
 * Everything that changes a home collection request.
 *
 * The controller validates and redirects; the rules about which status may
 * follow which live here, so a status cannot be forced by posting a crafted
 * form to a transition URL.
 */
class HomeCollectionService
{
    /**
     * Store a public request and announce it.
     *
     * The announcement happens after the row is committed. A mail server
     * that is down must not roll back a request the patient has already
     * been told was received.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): HomeCollection
    {
        $request = DB::transaction(function () use ($data): HomeCollection {
            $request = HomeCollection::create([
                ...$data,
                'status' => HomeCollection::PENDING,
                'source' => 'web',
            ]);

            // The reference embeds the id, so it can only be written once
            // the row exists.
            $request->forceFill([
                'reference' => sprintf('HSC-%s-%05d', $request->created_at?->format('Y') ?? date('Y'), $request->id),
            ])->save();

            return $request;
        });

        $this->announce($request);

        return $request;
    }

    /**
     * Tell the hospital. Records whether it actually went out.
     *
     * A failure here is logged, not thrown: the patient's request is safe
     * and the row is visible in the admin table either way.
     */
    public function announce(HomeCollection $request): bool
    {
        $sms = sprintf(
            'New home collection %s: %s, %s %s. Call %s.',
            $request->reference(),
            $request->name,
            $request->preferred_date?->format('d M'),
            $request->slotLabel(),
            $request->phone,
        );

        $delivered = HomeCollectionRecipient::dispatchToInternal(new NewHomeCollectionRequest($request), $sms);

        if ($delivered) {
            $request->forceFill(['notified_at' => now()])->save();
        } else {
            Log::warning('Home collection request stored but no notification could be delivered.', [
                'id' => $request->id,
                'reference' => $request->reference(),
            ]);
        }

        return $delivered;
    }

    /** Confirm a request and tell the patient a phlebotomist is coming. */
    public function confirm(HomeCollection $request, ?int $userId = null, ?string $note = null): HomeCollection
    {
        $this->assertTransition($request, [HomeCollection::PENDING, HomeCollection::CANCELLED, HomeCollection::REJECTED]);

        $request->forceFill([
            'status' => HomeCollection::CONFIRMED,
            'confirmed_at' => now(),
            'handled_by' => $userId,
            'admin_note' => $note ?: $request->admin_note,
            'rejection_reason' => null,
        ])->save();

        $this->notifyPatient($request);

        return $request->refresh();
    }

    public function complete(HomeCollection $request, ?int $userId = null): HomeCollection
    {
        $this->assertTransition($request, [HomeCollection::CONFIRMED]);

        $request->forceFill([
            'status' => HomeCollection::COMPLETED,
            'completed_at' => now(),
            'handled_by' => $userId,
        ])->save();

        return $request->refresh();
    }

    public function reject(HomeCollection $request, string $reason, ?int $userId = null): HomeCollection
    {
        $this->assertTransition($request, [HomeCollection::PENDING, HomeCollection::CONFIRMED]);

        $request->forceFill([
            'status' => HomeCollection::REJECTED,
            'rejection_reason' => $reason,
            'handled_by' => $userId,
        ])->save();

        return $request->refresh();
    }

    public function cancel(HomeCollection $request, ?int $userId = null): HomeCollection
    {
        $this->assertTransition($request, [HomeCollection::PENDING, HomeCollection::CONFIRMED]);

        $request->forceFill([
            'status' => HomeCollection::CANCELLED,
            'cancelled_at' => now(),
            'handled_by' => $userId,
        ])->save();

        return $request->refresh();
    }

    /**
     * The confirmation message to the patient.
     *
     * Only ever called from `confirm()`. If the patient gave no email and
     * there is no working SMS gateway, this records nothing and the front
     * desk is expected to phone — which is why `patient_notified_at` stays
     * null and is surfaced in the admin table.
     */
    public function notifyPatient(HomeCollection $request): bool
    {
        if (! $request->email && ! $request->phone) {
            return false;
        }

        $recipient = new HomeCollectionRecipient($request->email, $request->phone);
        $delivered = false;

        if ($request->email) {
            try {
                \Illuminate\Support\Facades\Notification::send($recipient, new HomeCollectionConfirmed($request));

                $delivered = true;
            } catch (\Throwable $e) {
                report($e);

                Log::warning('Home collection confirmed but the patient email failed.', [
                    'id' => $request->id,
                ]);
            }
        }

        // A text is often the only channel that reaches the patient, so it
        // is attempted even when there is no email address.
        $sms = sprintf(
            'AMZ: your home sample collection %s is confirmed for %s, %s. Our phlebotomist will call before arriving. Hotline %s.',
            $request->reference(),
            $request->preferred_date?->format('d M'),
            $request->slotLabel(),
            config('home_collection.hotline', '10699'),
        );

        $delivered = app(SmsService::class)->send($recipient->smsNumber(), $sms) || $delivered;

        // Only claim the patient was told if something actually went out.
        // The admin table surfaces a null here as "patient not notified",
        // which is the prompt for the front desk to phone instead.
        if ($delivered) {
            $request->forceFill(['patient_notified_at' => now()])->save();
        } else {
            Log::warning('Home collection confirmed, but no channel reached the patient. Front desk should phone.', [
                'id' => $request->id,
                'reference' => $request->reference(),
            ]);
        }

        return $delivered;
    }

    /**
     * Admin listing with search, status and date filtering.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return HomeCollection::query()
            ->when(
                ! empty($filters['search']),
                fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($filters): void {
                    $term = '%'.trim((string) $filters['search']).'%';
                    $inner->where('name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('reference', 'like', $term)
                        ->orWhere('address', 'like', $term);
                }),
            )
            ->when(! empty($filters['status']), fn (Builder $q): Builder => $q->where('status', $filters['status']))
            ->when(! empty($filters['from']), fn (Builder $q): Builder => $q->whereDate('preferred_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $q): Builder => $q->whereDate('preferred_date', '<=', $filters['to']))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Counts for the summary strip above the table. */
    public function counts(): array
    {
        $rows = HomeCollection::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'pending' => (int) ($rows[HomeCollection::PENDING] ?? 0),
            'confirmed' => (int) ($rows[HomeCollection::CONFIRMED] ?? 0),
            'completed' => (int) ($rows[HomeCollection::COMPLETED] ?? 0),
            'today' => HomeCollection::query()->whereDate('preferred_date', today())->count(),
        ];
    }

    /** @param array<int, string> $allowed */
    private function assertTransition(HomeCollection $request, array $allowed): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw new \RuntimeException(
                "A {$request->status} request cannot change state that way. Refresh and try again."
            );
        }
    }
}
