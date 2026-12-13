<?php

namespace Modules\FRONTEND\Support\Transitions;

use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Support\Clock;

class CompleteTransition implements HomeCollectionTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'complete';
    }

    public function to(): string
    {
        return HomeCollection::COMPLETED;
    }

    /** Only a confirmed visit can be completed; a pending one never happened. */
    public function from(): array
    {
        return [HomeCollection::CONFIRMED];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(HomeCollection $request, array $context = []): array
    {
        return [
            'status' => HomeCollection::COMPLETED,
            'completed_at' => $this->clock->now(),
        ];
    }
}
