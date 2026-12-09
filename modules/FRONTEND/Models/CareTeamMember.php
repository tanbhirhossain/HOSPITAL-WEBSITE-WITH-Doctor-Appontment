<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One person on a care unit's team. Photograph lives in Spatie `photo`.
 */
class CareTeamMember extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'care_team_id',
        'name',
        'role',
        'qualification',
        'bio',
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

    public function team(): BelongsTo
    {
        return $this->belongsTo(CareTeam::class, 'care_team_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $url = $this->getFirstMediaUrl(MediaCollection::PHOTO);

            return $url !== '' ? $url : null;
        });
    }
}
