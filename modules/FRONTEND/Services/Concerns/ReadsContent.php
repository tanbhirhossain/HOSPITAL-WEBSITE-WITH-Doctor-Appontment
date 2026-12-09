<?php

namespace Modules\FRONTEND\Services\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\FRONTEND\Support\PageContent;

/**
 * Shared read helper for the public pages.
 *
 * A checkout that has not been migrated or seeded yet must still render —
 * so every query is guarded: if the table is missing (or the connection is
 * down) the page gets an empty collection and shows its empty state
 * instead of throwing.
 */
trait ReadsContent
{
    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  (callable(Builder): Builder)|null  $callback
     * @return Collection<int, \Illuminate\Database\Eloquent\Model>
     */
    protected function all(string $model, ?callable $callback = null, int $limit = 0): Collection
    {
        if (! PageContent::tableReady((new $model)->getTable())) {
            return collect();
        }

        try {
            /** @var Builder $query */
            $query = $model::query()->active()->ordered();

            if ($callback !== null) {
                $query = $callback($query) ?? $query;
            }

            if ($limit > 0) {
                $query->limit($limit);
            }

            return $query->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Same guard for queries on models owned by another module (departments,
     * doctors, symptoms), which have no `active()`/`ordered()` pair.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  callable(Builder): Builder  $callback
     * @return Collection<int, \Illuminate\Database\Eloquent\Model>
     */
    protected function query(string $model, callable $callback): Collection
    {
        if (! PageContent::tableReady((new $model)->getTable())) {
            return collect();
        }

        try {
            return $callback($model::query())->get();
        } catch (\Throwable) {
            return collect();
        }
    }
}
