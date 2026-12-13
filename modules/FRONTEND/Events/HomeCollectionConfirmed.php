<?php

namespace Modules\FRONTEND\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * Staff have confirmed a home collection request.
 *
 * This is the only thing that may trigger telling the patient a
 * phlebotomist is coming — never the initial submission.
 */
class HomeCollectionConfirmed
{
    use Dispatchable;

    public function __construct(
        public readonly HomeCollection $request,
    ) {}
}
