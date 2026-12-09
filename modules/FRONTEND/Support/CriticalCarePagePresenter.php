<?php

namespace Modules\FRONTEND\Support;

use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Models\CriticalCarePage;

/**
 * Shapes the listing-page row into the props CriticalCare.vue already consumes.
 */
class CriticalCarePagePresenter
{
    /**
     * @return array{copy: array<string, mixed>, moments: array<int, array<string, mixed>>, steps: array<int, array<string, mixed>>, seo: array<string, mixed>}
     */
    public static function listing(CriticalCarePage $page): array
    {
        $t = is_array($page->translations) ? $page->translations : [];
        $pick = fn (?string $value, string $field): ?string => Localized::pick($value, $t, $field);

        $pills = self::chips($page->hero_pills);
        $highlights = self::cards($page->hero_highlights, $t, 'hero_highlights');
        $features = self::cards($page->feature_cards, $t, 'feature_cards');
        $steps = self::steps($page->journey_steps, $t, 'journey_steps');

        $phone = $page->emergency_banner_phone ?: PageContent::setting('hotline.number', '10699');

        return [
            'copy' => [
                'hero' => [
                    'badge' => $pick($page->hero_tagline, 'hero_tagline') ?: 'AMZ Critical Care',
                    'title' => $pick($page->hero_title, 'hero_title'),
                    'subtitle' => $pick($page->hero_description, 'hero_description'),
                    'image' => $page->heroImageUrl,
                    'images' => $page->heroGalleryUrls(),
                    'items' => $pills,
                    'payload' => [
                        'overlay_kicker' => $pick($page->hero_badge_title, 'hero_badge_title'),
                        'overlay_title' => $pick($page->hero_badge_subtitle, 'hero_badge_subtitle'),
                    ],
                ],
                'quick' => [
                    'items' => array_map(fn (array $item): array => [
                        'icon' => $item['icon'] ?? 'phone',
                        'title' => $item['title'] ?? '',
                        'body' => $item['subtitle'] ?? $item['body'] ?? '',
                        'url' => $item['url'] ?? null,
                    ], $highlights),
                ],
                'moments' => [
                    'badge' => $pick($page->features_tagline, 'features_tagline'),
                    'title' => $pick($page->features_title, 'features_title'),
                    'subtitle' => $pick($page->features_description, 'features_description'),
                ],
                'levels' => [
                    'badge' => $pick($page->units_tagline, 'units_tagline'),
                    'title' => $pick($page->units_title, 'units_title'),
                    'subtitle' => $pick($page->units_description, 'units_description'),
                ],
                'journey' => [
                    'badge' => $pick($page->journey_tagline, 'journey_tagline'),
                    'title' => $pick($page->journey_title, 'journey_title'),
                    'subtitle' => $pick($page->journey_description, 'journey_description'),
                ],
                'emergency' => [
                    'title' => $pick($page->emergency_banner_title, 'emergency_banner_title'),
                    'primary_button' => [
                        'text' => 'Call Emergency',
                        'url' => str_starts_with((string) $phone, 'tel:') ? $phone : 'tel:'.$phone,
                    ],
                ],
                'cta' => [
                    'title' => $pick($page->footer_cta_title, 'footer_cta_title'),
                    'subtitle' => $pick($page->footer_cta_description, 'footer_cta_description'),
                    'primary_button' => [
                        'text' => $pick($page->footer_cta_primary_btn_text, 'footer_cta_primary_btn_text'),
                        'url' => $page->footer_cta_primary_btn_link,
                    ],
                ],
            ],
            'moments' => array_map(function (array $item, int $index): array {
                return [
                    'number' => $item['step'] ?? $item['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'title' => $item['title'] ?? '',
                    'body' => $item['description'] ?? $item['body'] ?? '',
                ];
            }, $features, array_keys($features)),
            'steps' => $steps,
            'seo' => self::seo($page),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function units(): array
    {
        if (! PageContent::tableReady('care_units')) {
            return [];
        }

        return CareUnit::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (CareUnit $unit): array => CareUnitPresenter::card($unit))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function seo(CriticalCarePage|CareUnit $owner): array
    {
        $seo = $owner->seo;

        return [
            'meta_title' => $seo?->meta_title,
            'meta_description' => $seo?->meta_description,
            'meta_keywords' => $seo?->meta_keywords,
            'canonical_url' => $seo?->canonical_url,
            'og_title' => $seo?->og_title,
            'og_description' => $seo?->og_description,
            'og_image' => $seo?->og_image,
        ];
    }

    /**
     * @return array<int, array{title: string, url: ?string}>
     */
    private static function chips(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $urls = [
            'Intensive Care Unit (ICU)' => '/critical-care/icu',
            'Coronary Care Unit (CCU)' => '/critical-care/ccu',
            'High Dependency Unit (HDU)' => '/critical-care/hdu',
            'Neonatal Intensive Care Unit (NICU)' => '/critical-care/nicu',
            'Post-Operative High Dependency Care Unit (Surgical HDU)' => '/critical-care/post-operative-care',
        ];

        $out = [];
        foreach ($value as $item) {
            $title = null;
            $url = null;
            if (is_string($item) && $item !== '') {
                $title = $item;
            } elseif (is_array($item) && filled($item['title'] ?? null)) {
                $title = (string) $item['title'];
                $url = $item['url'] ?? null;
            }
            if ($title === null) {
                continue;
            }
            $out[] = [
                'title' => $title,
                'url' => is_string($url) && $url !== '' ? $url : ($urls[$title] ?? null),
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function cards(mixed $value, mixed $translations, string $field): array
    {
        if (! is_array($value)) {
            return [];
        }

        $overlay = [];
        $locale = app()->getLocale();
        if ($locale !== 'en' && is_array($translations) && is_array($translations[$locale][$field] ?? null)) {
            $overlay = $translations[$locale][$field];
        }

        $out = [];
        foreach (array_values($value) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }
            $bn = is_array($overlay[$index] ?? null) ? $overlay[$index] : [];
            $out[] = array_merge($item, array_filter($bn, fn ($v) => $v !== null && $v !== ''));
        }

        return $out;
    }

    /**
     * @return array<int, array{number: string, title: string, body: string}>
     */
    private static function steps(mixed $value, mixed $translations, string $field): array
    {
        $cards = self::cards($value, $translations, $field);
        $out = [];
        foreach ($cards as $index => $item) {
            $out[] = [
                'number' => (string) ($item['step'] ?? $item['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)),
                'title' => $item['title'] ?? '',
                'body' => $item['description'] ?? $item['body'] ?? '',
            ];
        }

        return $out;
    }
}
