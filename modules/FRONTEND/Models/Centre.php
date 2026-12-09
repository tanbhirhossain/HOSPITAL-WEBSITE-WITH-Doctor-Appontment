<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Modules\CORE\Support\MediaCollection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;


/**
 * A centre of excellence.
 *
 * Centres are marketing groupings, deliberately separate from the DOCTOR
 * module's clinical `departments`. Each centre is editable in its own
 * CRUD and renders on a page of its own.
 */
class Centre extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'body',
        'image',
        'link_url',
        'link_label',
        'sort_order',
        'is_active',
        'payload',
        'translations',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'payload' => 'array',
            'translations' => 'array',
        ];
    }

    public function contents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CentreContent::class)->orderBy('sort_order')->orderBy('id');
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
     * An uploaded image wins; the URL column is the fallback for rows
     * created before the media library was wired in.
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
