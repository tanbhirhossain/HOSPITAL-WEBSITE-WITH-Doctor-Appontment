<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One editable block on a Centre page: identity card, need tile, service
 * or FAQ. Same idea as department_contents, scoped to a centre.
 */
class CentreContent extends Model
{
    public const IDENTITY = 'identity';
    public const NEED = 'need';
    public const SERVICE = 'service';
    public const FAQ = 'faq';

    public const TYPES = [self::IDENTITY, self::NEED, self::SERVICE, self::FAQ];

    protected $fillable = [
        'centre_id',
        'type',
        'title',
        'body',
        'icon',
        'image',
        'sort_order',
        'is_active',
        'translations',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'translations' => 'array',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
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
