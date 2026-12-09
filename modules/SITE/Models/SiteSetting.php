<?php

namespace Modules\SITE\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value storage for the handful of one-off strings the public site
 * needs but that do not justify a dedicated table.
 *
 * Cached forever and flushed on write: these are read on every page
 * render, and they change only when an editor saves them.
 */
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'site.settings';

    public static function remember(string $key, mixed $default = null): mixed
    {
        $settings = Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => static::query()->pluck('value', 'key')->all(),
        );

        return $settings[$key] ?? $default;
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            Cache::forget(self::CACHE_KEY);
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
