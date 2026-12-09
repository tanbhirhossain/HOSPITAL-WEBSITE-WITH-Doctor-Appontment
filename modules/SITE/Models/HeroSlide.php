<?php

namespace Modules\SITE\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** One full-bleed background image in the homepage hero rotation. */
class HeroSlide extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'title',
        'heading_title',
        'highlight_text',
        'image',
        'alt_text',
        'link_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::FEATURED)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addStandardImageConversions();
    }

    /**
     * An uploaded image wins; the URL column is the fallback so a slide
     * seeded with a path still renders before anything is uploaded.
     *
     * @return Attribute<string, null>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->hasMedia(MediaCollection::FEATURED)) {
                return $this->getFirstMediaUrl(MediaCollection::FEATURED);
            }

            return $this->image;
        });
    }

}
