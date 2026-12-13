<?php

namespace Modules\FRONTEND\Support\Transitions;

use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Models\HomeCollection;

class RejectTransition implements HomeCollectionTransition
{
    public function name(): string
    {
        return 'reject';
    }

    public function to(): string
    {
        return HomeCollection::REJECTED;
    }

    public function from(): array
    {
        return [HomeCollection::PENDING, HomeCollection::CONFIRMED];
    }

    /**
     * A reason is mandatory: it is kept on the record and is the only thing
     * that explains the refusal if the patient calls to ask.
     *
     * @param  array<string, mixed>  $context
     */
    public function columns(HomeCollection $request, array $context = []): array
    {
        return [
            'status' => HomeCollection::REJECTED,
            'rejection_reason' => $context['reason'] ?? null,
        ];
    }
}
