<?php

namespace Modules\SITE\Services;

use Modules\SITE\Interfaces\SettingRepositoryInterface;

/**
 * The site-wide settings screen.
 *
 * Settings are a fixed, curated list rather than a free key/value grid:
 * an editor picks from labelled fields, so a typo cannot silently break
 * a page that reads a key nothing else knows about. Adding a setting
 * means adding an entry to FIELDS below.
 */
class SettingService
{
    /**
     * key => [label, type, hint]
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const FIELDS = [
        'hotline' => ['Emergency hotline', 'tel', 'Shown in the header and footer, e.g. 10699'],
        'email' => ['Contact email', 'email', 'Used for the footer email link'],
        'address' => ['Hospital address', 'textarea', 'Shown in the footer contact block'],
        'map_embed' => ['Map embed URL', 'url', 'Google Maps embed src, used on the contact page'],
        'opening_hours' => ['Opening hours', 'text', 'e.g. Sat - Thu, 9:00 AM - 8:00 PM'],
    ];

    public function __construct(
        private readonly SettingRepositoryInterface $repository,
    ) {}

    /**
     * Current values for every declared field, so the form always renders
     * an input per field even when nothing has been saved yet.
     *
     * @return array<string, string|null>
     */
    public function values(): array
    {
        $saved = $this->saved();
        $out = [];

        foreach (array_keys(self::FIELDS) as $key) {
            $out[$key] = $saved[$key] ?? null;
        }

        return $out;
    }

    /** @return array<string, string|null> */
    public function saved(): array
    {
        try {
            return $this->repository->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string|null>
     */
    public function save(array $data): array
    {
        // Only the declared fields are persisted: anything else in the
        // payload is ignored rather than written as an unknown key.
        $values = [];

        foreach (array_keys(self::FIELDS) as $key) {
            $values[$key] = array_key_exists($key, $data) ? $data[$key] : null;
        }

        $this->repository->setMany($values);

        return $values;
    }

    /**
     * Read a single setting, with the given default when unset.
     * Used by the public site through the SITE facade below.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            return \Modules\SITE\Models\SiteSetting::remember($key) ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
