<?php

namespace Modules\SITE\Repositories;

use Illuminate\Support\Facades\DB;
use Modules\SITE\Interfaces\SettingRepositoryInterface;
use Modules\SITE\Models\SiteSetting;

/**
 * Reads and writes settings as a keyed map. Saving goes through the
 * model so its cache-flushing hooks fire; the read side stays cheap.
 */
class SettingRepository implements SettingRepositoryInterface
{
    public function all(): array
    {
        return SiteSetting::query()->pluck('value', 'key')->all();
    }

    public function setMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value === null ? null : (string) $value],
                );
            }
        });
    }
}
