<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;
use Modules\CORE\Models\SeoMetaData;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Modules\FRONTEND\Support\AssetUrl;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One critical-care unit (ICU, CCU, HDU, …) with its own public page.
 *
 * Card / hero / overview / assistance photographs live in Spatie collections;
 * the matching string columns are URL fallbacks for seeded assets.
 */
class CareUnit extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'slug',
        'title',
        'short_description',
        'card_image',
        'hero_title',
        'hero_description',
        'hero_image',
        'hero_badge_title',
        'hero_badge_subtitle',
        'hero_pills',
        'overview_tagline',
        'overview_quote',
        'overview_content',
        'overview_banner_image',
        'overview_banner_title',
        'overview_highlights',
        'feature_cards',
        'process_tagline',
        'process_title',
        'process_steps',
        'team_section_title',
        'team_badge_text',
        'team_roles',
        'gallery',
        'gallery_visible',
        'assistance_title',
        'assistance_image',
        'assistances',
        'faq_title',
        'faqs',
        'cta_title',
        'cta_description',
        'sort_order',
        'is_active',
        'translations',
    ];

    protected function casts(): array
    {
        return [
            'hero_pills' => 'array',
            'overview_highlights' => 'array',
            'feature_cards' => 'array',
            'process_steps' => 'array',
            'team_roles' => 'array',
            'gallery' => 'array',
            'gallery_visible' => 'boolean',
            'assistances' => 'array',
            'faqs' => 'array',
            'translations' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        foreach ([MediaCollection::FEATURED, MediaCollection::HERO, MediaCollection::BANNER, MediaCollection::ASSISTANCE] as $name) {
            $this->addMediaCollection($name)
                ->singleFile()
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
        }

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

    public function teams(): HasMany
    {
        return $this->hasMany(CareTeam::class)->ordered();
    }

    protected static function booted(): void
    {
        static::saving(function (self $unit): void {
            if (blank($unit->slug) && filled($unit->title)) {
                $unit->slug = Str::slug($unit->title);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    protected function cardImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->hasMedia(MediaCollection::FEATURED)) {
                return AssetUrl::relative($this->getFirstMediaUrl(MediaCollection::FEATURED));
            }

            return AssetUrl::relative($this->card_image);
        });
    }

    protected function heroImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->hasMedia(MediaCollection::HERO)) {
                return AssetUrl::relative($this->getFirstMediaUrl(MediaCollection::HERO));
            }

            return AssetUrl::relative($this->hero_image ?: $this->card_image);
        });
    }

    protected function overviewBannerUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->hasMedia(MediaCollection::BANNER)) {
                return AssetUrl::relative($this->getFirstMediaUrl(MediaCollection::BANNER));
            }

            return AssetUrl::relative($this->overview_banner_image);
        });
    }

    protected function assistanceImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->hasMedia(MediaCollection::ASSISTANCE)) {
                return AssetUrl::relative($this->getFirstMediaUrl(MediaCollection::ASSISTANCE));
            }

            return AssetUrl::relative($this->assistance_image);
        });
    }

    /**
     * @return array<int, array{image: string, label: string|null, featured: bool}>
     */
    public function galleryItems(): array
    {
        $media = $this->getMedia(MediaCollection::GALLERY);

        if ($media->isNotEmpty()) {
            return $media->values()->map(fn (Media $item, int $index): array => [
                'image' => AssetUrl::relative($item->getUrl()),
                'label' => $item->getCustomProperty('alt') ?: $item->name,
                'featured' => $index === 0,
            ])->all();
        }

        $rows = is_array($this->gallery) ? $this->gallery : [];

        return array_values(array_filter(array_map(function (mixed $row): ?array {
            if (! is_array($row) || blank($row['image'] ?? null)) {
                return null;
            }

            return [
                'image' => (string) AssetUrl::relative((string) $row['image']),
                'label' => $row['alt'] ?? $row['label'] ?? null,
                'featured' => (bool) ($row['featured'] ?? false),
            ];
        }, $rows)));
    }
}
