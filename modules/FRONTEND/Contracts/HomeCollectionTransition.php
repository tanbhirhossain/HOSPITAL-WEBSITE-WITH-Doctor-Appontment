<?php

namespace Modules\FRONTEND\Contracts;

use Modules\FRONTEND\Models\HomeCollection;

/**
 * One legal move between home collection states.
 *
 * Mirrors APPOINTMENT\Contracts\AppointmentTransition: the lifecycle used
 * to be five near-identical methods on the service, each hard-coding the
 * statuses it would accept. Each transition is now a class that declares
 * where it may start and what it writes, so a new state is a new class.
 */
interface HomeCollectionTransition
{
    /** The name this transition is registered under, e.g. `confirm`. */
    public function name(): string;

    /** The status the request ends up in. */
    public function to(): string;

    /** Statuses this transition may be applied from. */
    public function from(): array;

    /**
     * Columns to write. Returned rather than applied, so the service stays
     * the only thing that touches the repository.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function columns(HomeCollection $request, array $context = []): array;
}
