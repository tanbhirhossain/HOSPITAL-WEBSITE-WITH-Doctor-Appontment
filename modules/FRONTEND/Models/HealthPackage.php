<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** A health checkup package with weekly / monthly / yearly pricing. */
class HealthPackage extends Model implements HasMedia
{
    /** The billing periods the public switcher offers. */
    use InteractsWithMedia;
    use RegistersImageConversions;

    public const PERIODS = ['weekly', 'monthly', 'yearly'];

    protected $fillable = [
        'title',
        'summary',
        'icon',
        'weekly_price',
        'monthly_price',
        'yearly_price',
        'link_url',
        'is_featured',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'weekly_price' => 'decimal:2',
            'monthly_price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Price for one of `weekly` / `monthly` / `yearly`, falling back to
     * whichever period does have a value so a card never renders empty.
     */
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

    public function priceFor(string $period): ?string
    {
        $column = in_array($period, self::PERIODS, true) ? $period.'_price' : 'monthly_price';

        foreach ([$column, 'monthly_price', 'weekly_price', 'yearly_price'] as $candidate) {
            if (filled($this->{$candidate})) {
                return (string) $this->{$candidate};
            }
        }

        return null;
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
