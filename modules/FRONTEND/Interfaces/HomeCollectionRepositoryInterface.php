<?php

namespace Modules\FRONTEND\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * Persistence for home collection requests.
 *
 * Declared here, and bound in the provider, so the service depends on an
 * abstraction rather than on Eloquent. This is the pattern the APPOINTMENT
 * module was refactored into; home collection follows it so the two are
 * readable the same way.
 */
interface HomeCollectionRepositoryInterface
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): HomeCollection;

    /** @param array<string, mixed> $columns */
    public function update(HomeCollection $request, array $columns): HomeCollection;

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** @return array<string, int> */
    public function counts(): array;
}
