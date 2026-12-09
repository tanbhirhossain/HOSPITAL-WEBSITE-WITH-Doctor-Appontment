<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Modules\CORE\Models\SeoMetaData;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Singleton row for the /critical-care listing.
 *
 * Images are Spatie media (`hero`); `hero_image` is a URL fallback so seeded
 * asset paths still render before anything is uploaded.
 */
class CriticalCarePage extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'hero_tagline',
        'hero_title',
        'hero_description',
        'hero_image',
        'hero_gallery',
        'hero_badge_title',
        'hero_badge_subtitle',
        'hero_pills',
        'hero_highlights',
        'features_tagline',
        'features_title',
        'features_description',
        'feature_cards',
        'units_tagline',
        'units_title',
        'units_description',
        'journey_tagline',
        'journey_title',
        'journey_description',
        'journey_steps',
        'emergency_banner_title',
        'emergency_banner_phone',
        'footer_cta_title',
        'footer_cta_description',
        'footer_cta_primary_btn_text',
        'footer_cta_primary_btn_link',
        'translations',
    ];

    protected function casts(): array
    {
        return [
            'hero_gallery' => 'array',
            'hero_pills' => 'array',
            'hero_highlights' => 'array',
            'feature_cards' => 'array',
            'journey_steps' => 'array',
            'translations' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::HERO)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

        $this->addMediaCollection(MediaCollection::GALLERY)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addStandardImageConversions();
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetaData::class, 'seoable');
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static();
    }

    protected function heroImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->exists && $this->hasMedia(MediaCollection::HERO)) {
                return $this->getFirstMediaUrl(MediaCollection::HERO);
            }

            return $this->hero_image;
        });
    }

    /**
     * Three listing-hero photographs: one wide, two stacked.
     *
     * @return array<int, string>
     */
    public function heroGalleryUrls(): array
    {
        $media = $this->exists ? $this->getMedia(MediaCollection::GALLERY) : collect();
        if ($media->isNotEmpty()) {
            return $media->map(fn (Media $item): string => $item->getUrl())->filter()->values()->all();
        }

        $rows = is_array($this->hero_gallery) ? $this->hero_gallery : [];
        $urls = [];
        foreach ($rows as $row) {
            if (is_string($row) && $row !== '') {
                $urls[] = $row;
                continue;
            }
            if (is_array($row) && filled($row['image'] ?? $row['url'] ?? null)) {
                $urls[] = (string) ($row['image'] ?? $row['url']);
            }
        }

        if ($urls === [] && filled($this->heroImageUrl)) {
            $urls[] = (string) $this->heroImageUrl;
        }

        return array_values($urls);
    }
}
