<?php

namespace Modules\FRONTEND\Support\Transitions;

use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Models\HomeCollection;
use Modules\FRONTEND\Support\Clock;

class ConfirmTransition implements HomeCollectionTransition
{
    public function __construct(
        private readonly Clock $clock,
    ) {}

    public function name(): string
    {
        return 'confirm';
    }

    public function to(): string
    {
        return HomeCollection::CONFIRMED;
    }

    /**
     * A cancelled or rejected request can be revived: the front desk often
     * reopens one after the patient calls back to rebook.
     */
    public function from(): array
    {
        return [HomeCollection::PENDING, HomeCollection::CANCELLED, HomeCollection::REJECTED];
    }

    /** @param  array<string, mixed>  $context */
    public function columns(HomeCollection $request, array $context = []): array
    {
        $columns = [
            'status' => HomeCollection::CONFIRMED,
            'confirmed_at' => $this->clock->now(),
            'rejection_reason' => null,
            'cancelled_at' => null,
        ];

        if (array_key_exists('note', $context) && $context['note']) {
            $columns['admin_note'] = $context['note'];
        }

        return $columns;
    }
}
