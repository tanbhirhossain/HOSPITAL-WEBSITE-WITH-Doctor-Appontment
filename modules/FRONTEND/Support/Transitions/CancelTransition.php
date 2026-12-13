<?php

namespace Modules\FRONTEND\Support\Transitions;

use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Support\Clock;

class CancelTransition implements HomeCollectionTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'cancel';
    }

    public function to(): string
    {
        return HomeCollection::CANCELLED;
    }

    public function from(): array
    {
        return [HomeCollection::PENDING, HomeCollection::CONFIRMED];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(HomeCollection $request, array $context = []): array
    {
        return [
            'status' => HomeCollection::CANCELLED,
            'cancelled_at' => $this->clock->now(),
        ];
    }
}
