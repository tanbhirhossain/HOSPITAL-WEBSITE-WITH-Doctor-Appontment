<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** A news item or a blog post. */
class Article extends Model implements HasMedia
{
    use InteractsWithMedia;
    use RegistersImageConversions;

    public const NEWS = 'news';
    public const BLOG = 'blog';

    protected $fillable = [
        'kind',
        'title',
        'slug',
        'excerpt',
        'body',
        'image',
        'author',
        'category',
        'meta',
        'translations',
        'published_at',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'translations' => 'array',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::FEATURED)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
    }

    /**
     * Overrides the no-op `registerMediaConversions()` that Spatie's
     * InteractsWithMedia trait provides.
     *
     * This is declared on the class on purpose: a method on the class takes
     * precedence over a trait method, whereas a second trait supplying the
     * same method name is a fatal collision error.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addStandardImageConversions();
    }

    protected static function booted(): void
    {
        static::saving(function (self $article): void {
            if (blank($article->slug)) {
                $article->slug = Str::slug($article->title);
            }
        });
    }

    public function scopeOfKind(Builder $query, string $kind): Builder
    {
        return $query->where('kind', $kind);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('published_at')->orWhere('published_at', '<=', now());
        });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('published_at')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Topic guides and videos live on the /blogs hub, not the homepage grid. */
    public function scopeStandard(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('meta')
                ->orWhereNull('meta->format')
                ->orWhere('meta->format', 'article');
        });
    }

    public function scopeOfFormat(Builder $query, string $format): Builder
    {
        return $query->where('meta->format', $format);
    }

    /**
     * An uploaded file wins over the URL column, so a post that has had an
     * image uploaded shows that rather than the seeded path.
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
