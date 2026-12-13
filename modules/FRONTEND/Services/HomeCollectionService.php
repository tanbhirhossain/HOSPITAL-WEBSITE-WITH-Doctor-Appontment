<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\FRONTEND\Events\HomeCollectionConfirmed;
use Modules\FRONTEND\Events\HomeCollectionRequested;
use Modules\FRONTEND\Exceptions\HomeCollectionException;
use Modules\FRONTEND\Interfaces\HomeCollectionRepositoryInterface;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Support\TransitionRegistry;

/**
 * Orchestration for home collection requests.
 *
 * This class used to do nine jobs: store, notify the front desk, confirm,
 * complete, reject, cancel, paginate, count and enforce the state machine.
 * It now stores and moves rows, and delegates the rest:
 *
 *   persistence   -> HomeCollectionRepositoryInterface
 *   lifecycle     -> Support\Transitions\*, via TransitionRegistry
 *   notification  -> Events + Listeners -> HomeCollectionNotifier
 *   presentation  -> HomeCollectionPresenter
 */
class HomeCollectionService
{
    public function __construct(
        private readonly HomeCollectionRepositoryInterface $repository,
        private readonly TransitionRegistry $transitions,
    ) {}

    /**
     * Store a public request and announce it.
     *
     * The event is dispatched after the transaction commits, so listeners
     * never act on a row that was rolled back.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): HomeCollection
    {
        $request = DB::transaction(function () use ($data): HomeCollection {
            $request = $this->repository->create([
                ...$data,
                'status' => HomeCollection::PENDING,
                'source' => 'web',
            ]);

            // The reference embeds the id, so it can only be written once
            // the row exists.
            return $this->repository->update($request, [
                'reference' => sprintf(
                    'HSC-%s-%05d',
                    $request->created_at?->format('Y') ?? date('Y'),
                    $request->id,
                ),
            ]);
        });

        HomeCollectionRequested::dispatch($request);

        return $request;
    }

    /**
     * Apply a named transition.
     *
     * The registry decides whether the move is legal; this method only
     * refuses an illegal one and reports it in words staff can act on.
     *
     * @param  array<string, mixed>  $context
     *
     * @throws HomeCollectionException
     */
    public function transition(HomeCollection $request, string $name, array $context = [], ?int $userId = null): HomeCollection
    {
        $transition = $this->transitions->get($name);

        if (! in_array($request->status, $transition->from(), true)) {
            throw HomeCollectionException::invalidTransition($request->status, $transition->to());
        }

        $columns = [
            ...$transition->columns($request, $context),
            'handled_by' => $userId,
        ];

        $updated = $this->repository->update($request, $columns);

        // The patient may only be told once staff have confirmed. The
        // listener is the only subscriber that notifies them.
        if ($transition->to() === HomeCollection::CONFIRMED) {
            HomeCollectionConfirmed::dispatch($updated);
        }

        return $updated;
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->repository->paginate($filters, $perPage);
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return $this->repository->counts();
    }

    /** Re-send the front-desk alert, for when the first one bounced. */
    public function announce(HomeCollection $request): void
    {
        HomeCollectionRequested::dispatch($request);
    }
}
