<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\DOCTOR\Models\Department;

/**
 * One bullet on a department page: a key service, a treated condition, a
 * health package, or an FAQ (where `body` carries the answer).
 */
class DepartmentContent extends Model
{
    public const SERVICE = 'service';
    public const CONDITION = 'condition';
    public const PACKAGE = 'package';
    public const FAQ = 'faq';
    public const TECHNOLOGY = 'technology';

    public const TYPES = [self::SERVICE, self::CONDITION, self::PACKAGE, self::FAQ, self::TECHNOLOGY];

    protected $fillable = [
        'department_id',
        'type',
        'title',
        'body',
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

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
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
