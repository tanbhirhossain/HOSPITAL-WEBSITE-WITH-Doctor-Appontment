<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\DOCTOR\Models\PageSection;
use Modules\SITE\Models\SiteSetting;

/**
 * Read side of the public site's editable copy.
 *
 * Section headings live in the DOCTOR module's `page_sections` table (the
 * admin already manages them there); everything this module owns lives in
 * the FRONTEND module. Both are cached, because the public site renders
 * them on every request.
 *
 * Every getter returns an empty structure rather than throwing when the
 * database is empty, so a fresh checkout renders a clean page with graceful
 * empty states instead of a stack trace.
 */
class PageContent
{
    /**
     * @param  int|null  $departmentId  null for site-wide copy
     * @return array<string, array<string, mixed>>
     */
    public static function sections(?int $departmentId = null): array
    {
        $cacheKey = sprintf('frontend.page_sections.%s', $departmentId ?? 'global');

        /** @var Collection<int, PageSection> $sections */
        $sections = Cache::remember($cacheKey, now()->addHour(), function () use ($departmentId): Collection {
            if (! self::tableReady('page_sections')) {
                return collect();
            }

            return PageSection::query()
                ->active()
                ->when($departmentId === null, fn ($q) => $q->whereNull('department_id'))
                ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
                ->orderBy('id')
                ->get();
        });

        return $sections
            ->mapWithKeys(fn (PageSection $section): array => [
                $section->section_key => PageSectionPresenter::make($section),
            ])
            ->all();
    }

    /**
     * A single section, or null when the editor has not created it yet.
     *
     * @return array<string, mixed>|null
     */
    public static function section(string $key, ?int $departmentId = null): ?array
    {
        return self::sections($departmentId)[$key] ?? null;
    }

    /**
     * Convenience accessor so a page never has to null-check a heading.
     *
     * @return array<string, mixed>
     */
    public static function sectionOrEmpty(string $key, ?int $departmentId = null): array
    {
        return self::section($key, $departmentId) ?? PageSectionPresenter::empty($key);
    }

    /**
     * All global sections whose key starts with `{page}.`, keyed by the
     * remainder (`about.hero` → `hero`). Used by the public About / Centres
     * / Critical Care pages so chrome is not frozen in Vue.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function copy(string $page): array
    {
        $prefix = $page.'.';
        $out = [];

        foreach (self::sections() as $key => $section) {
            if (! str_starts_with($key, $prefix)) {
                continue;
            }

            $out[substr($key, strlen($prefix))] = $section;
        }

        return $out;
    }

    /** A one-off string, e.g. the hero's highlighted phrase or the map URL. */
    public static function setting(string $key, mixed $default = null): mixed
    {
        if (! self::tableReady('site_settings')) {
            return $default;
        }

        return SiteSetting::remember($key, $default);
    }

    public static function forget(): void
    {
        Cache::forget('frontend.page_sections.global');
        Cache::forget(SiteSetting::CACHE_KEY);
    }

    /**
     * Guard for a freshly migrated (or not-yet-migrated) database: the
     * public pages must render before `php artisan migrate --seed` has run.
     */
    public static function tableReady(string $table): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
