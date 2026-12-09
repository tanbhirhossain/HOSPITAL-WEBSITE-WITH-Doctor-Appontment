<?php

namespace Modules\FRONTEND\Support;

/**
 * Overlay a translations.{locale} bag onto English fields.
 *
 * Empty overlay values are ignored so an unpublished Bangla field falls
 * back to English rather than blanking the page.
 */
class Localized
{
    public static function pick(?string $value, mixed $translations, string $field): ?string
    {
        $locale = app()->getLocale();

        if ($locale !== 'en' && is_array($translations)) {
            $overlay = $translations[$locale] ?? null;
            if (is_array($overlay) && filled($overlay[$field] ?? null)) {
                return (string) $overlay[$field];
            }
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    public static function merge(array $base, mixed $translations): array
    {
        $locale = app()->getLocale();

        if ($locale === 'en' || ! is_array($translations)) {
            return $base;
        }

        $overlay = $translations[$locale] ?? null;

        if (! is_array($overlay) || $overlay === []) {
            return $base;
        }

        return self::overlay($base, $overlay);
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overlay
     * @return array<string, mixed>
     */
    private static function overlay(array $base, array $overlay): array
    {
        foreach ($overlay as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::overlay($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }
}
