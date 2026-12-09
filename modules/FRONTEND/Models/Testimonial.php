<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** A patient story shown in the homepage carousel. */
class Testimonial extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'patient_name',
        'role',
        'quote',
        'rating',
        'photo',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::PHOTO)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addStandardImageConversions();
    }

    /**
     * Rendered star string, e.g. "★★★★★".
     *
     * @return array<int, string>
     */
    public function getStarsAttribute(): array
    {
        return array_fill(0, max(0, min(5, (int) $this->rating)), '*');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
