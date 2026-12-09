<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of the critical care page: a moment in the care journey, a level
 * of care such as ICU or HDU, a step, or an FAQ answer.
 */
class CriticalCareContent extends Model
{
    public const MOMENT = 'moment';
    public const LEVEL = 'level';
    public const STEP = 'step';
    public const FAQ = 'faq';

    public const TYPES = [self::MOMENT, self::LEVEL, self::STEP, self::FAQ];

    protected $fillable = [
        'type',
        'number',
        'title',
        'slug',
        'lead',
        'body',
        'image',
        'meta',
        'translations',
        'action_text',
        'action_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'translations' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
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
