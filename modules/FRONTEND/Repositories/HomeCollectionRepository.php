<?php

namespace Modules\FRONTEND\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\FRONTEND\Interfaces\HomeCollectionRepositoryInterface;
use Modules\FRONTEND\Models\HomeCollection;

class HomeCollectionRepository implements HomeCollectionRepositoryInterface
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): HomeCollection
    {
        return HomeCollection::create($attributes);
    }

    /** @param array<string, mixed> $columns */
    public function update(HomeCollection $request, array $columns): HomeCollection
    {
        $request->forceFill($columns)->save();

        return $request->refresh();
    }

    /** @param array<string, mixed> $filters */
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
            // Pending first: the list is a work queue, not an archive.
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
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
}
