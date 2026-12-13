<?php

namespace Modules\FRONTEND\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * A patient has submitted a home collection request.
 *
 * Dispatched after the row is committed. Nothing in the service knows or
 * cares who listens, which is what lets the front-desk alert, an audit
 * trail or a dashboard counter be added without touching the service.
 */
class HomeCollectionRequested
{
    use Dispatchable;

    public function __construct(
        public readonly HomeCollection $request,
    ) {}
}
