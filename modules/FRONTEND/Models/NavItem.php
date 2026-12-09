<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A public header link, optionally opening a mega menu. */
class NavItem extends Model
{
    public const MEGA_DOCTORS = 'doctors';

    public const MEGA_DEPARTMENTS = 'departments';

    public const MEGA_BLOGS = 'blogs';

    public const MEGA_TYPES = [
        self::MEGA_DOCTORS,
        self::MEGA_DEPARTMENTS,
        self::MEGA_BLOGS,
    ];

    protected $fillable = [
        'label',
        'label_bn',
        'url',
        'mega_type',
        'per_page',
        'description',
        'description_bn',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'per_page' => 'integer',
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

    public function labelFor(string $locale): string
    {
        if ($locale === 'bn' && filled($this->label_bn)) {
            return (string) $this->label_bn;
        }

        return (string) $this->label;
    }

    public function descriptionFor(string $locale): ?string
    {
        if ($locale === 'bn' && filled($this->description_bn)) {
            return (string) $this->description_bn;
        }

        return $this->description;
    }
}
