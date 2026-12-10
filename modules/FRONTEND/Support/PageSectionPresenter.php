<?php

namespace Modules\FRONTEND\Support;

use Modules\DOCTOR\Models\PageSection;

/**
 * Shapes a `page_sections` row into the array the Vue pages consume.
 *
 * The homepage highlights one phrase inside a heading in brand red —
 * "…with *a steady hand.*", "Patient *stories*". That phrase is configured
 * as a site setting (`{key}.highlight`) so an editor can change the
 * highlight without editing the heading itself, and `title_parts` hands
 * the component the three pieces ready to render.
 *
 * Locale overlays from `translations.{locale}` replace matching fields
 * (and payload items) when the visitor is not on English.
 */
class PageSectionPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function make(PageSection $section): array
    {
        $highlight = trim((string) PageContent::setting($section->section_key.'.highlight', ''));
        $payload = is_array($section->payload) ? $section->payload : [];
        $translations = is_array($section->translations) ? $section->translations : [];

        $locale = app()->getLocale();
        $overlay = ($locale !== 'en' && isset($translations[$locale]) && is_array($translations[$locale]))
            ? $translations[$locale]
            : [];

        $badge = self::pick($overlay, 'badge', $section->badge);
        $title = self::pick($overlay, 'title', $section->title);
        $subtitle = self::pick($overlay, 'subtitle', $section->subtitle);
        $image = self::pick($overlay, 'image', $section->image);
        $primaryText = self::pick($overlay, 'primary_button_text', $section->primary_button_text);
        $primaryUrl = self::pick($overlay, 'primary_button_url', $section->primary_button_url);
        $secondaryText = self::pick($overlay, 'secondary_button_text', $section->secondary_button_text);
        $secondaryUrl = self::pick($overlay, 'secondary_button_url', $section->secondary_button_url);

        $localizedPayload = $payload;
        if (isset($overlay['payload']) && is_array($overlay['payload'])) {
            $localizedPayload = array_replace_recursive($payload, $overlay['payload']);
        }

        $items = $localizedPayload['items'] ?? [];

        return [
            'key' => $section->section_key,
            'badge' => $badge,
            'title' => $title,
            'subtitle' => $subtitle,
            'image' => $image,
            'primary_button' => self::button($primaryText, $primaryUrl),
            'secondary_button' => self::button($secondaryText, $secondaryUrl),
            'primary_button_text' => $primaryText,
            'primary_button_url' => $primaryUrl,
            'secondary_button_text' => $secondaryText,
            'secondary_button_url' => $secondaryUrl,
            'title_parts' => self::splitHighlight((string) $title, $highlight),
            'items' => is_array($items) ? array_values($items) : [],
            'payload' => $localizedPayload,
        ];
    }

    /**
     * A neutral placeholder so a page can render its heading slot before
     * the section has been authored in the admin panel.
     *
     * @return array<string, mixed>
     */
    public static function empty(string $key): array
    {
        return [
            'key' => $key,
            'badge' => null,
            'title' => null,
            'subtitle' => null,
            'image' => null,
            'primary_button' => null,
            'secondary_button' => null,
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'title_parts' => ['before' => '', 'highlight' => null, 'after' => ''],
            'items' => [],
            'payload' => [],
        ];
    }

    /**
     * @return array{before: string, highlight: string|null, after: string}
     */
    public static function splitHighlight(string $title, string $highlight): array
    {
        // A phrase wrapped in **double asterisks** marks the brand-red part
        // inline, so a heading can be authored in a single field:
        // "Turning hope into **Life**". The markers are stripped on render.
        if (preg_match('/\*\*(.+?)\*\*/', $title, $m, PREG_OFFSET_CAPTURE) === 1) {
            $offset = $m[0][1];

            return [
                'before' => str_replace('**', '', substr($title, 0, $offset)),
                'highlight' => trim($m[1][0]),
                'after' => str_replace('**', '', substr($title, $offset + strlen($m[0][0]))),
            ];
        }

        if ($highlight === '' || ! str_contains($title, $highlight)) {
            return ['before' => $title, 'highlight' => null, 'after' => ''];
        }

        $position = strpos($title, $highlight);

        return [
            'before' => substr($title, 0, $position),
            'highlight' => $highlight,
            'after' => substr($title, $position + strlen($highlight)),
        ];
    }

    /**
     * @return array{text: string, url: string}|null
     */
    private static function button(?string $text, ?string $url): ?array
    {
        if (blank($text)) {
            return null;
        }

        return [
            'text' => $text,
            'url' => filled($url) ? $url : '#',
        ];
    }

    private static function pick(array $overlay, string $field, mixed $fallback): mixed
    {
        if (array_key_exists($field, $overlay) && $overlay[$field] !== null && $overlay[$field] !== '') {
            return $overlay[$field];
        }

        return $fallback;
    }
}
