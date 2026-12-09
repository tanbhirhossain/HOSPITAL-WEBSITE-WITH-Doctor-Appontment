<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A named team that belongs to one critical-care unit (ICU team, CCU team, …).
 */
class CareTeam extends Model
{
    protected $fillable = [
        'care_unit_id',
        'slug',
        'title',
        'lead',
        'initials',
        'action_label',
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

    protected static function booted(): void
    {
        static::saving(function (self $team): void {
            if (blank($team->slug) && filled($team->title)) {
                $team->slug = Str::slug($team->title);
            }
        });
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CareUnit::class, 'care_unit_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CareTeamMember::class)->ordered();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function initials(): string
    {
        if (filled($this->initials)) {
            return strtoupper((string) $this->initials);
        }

        return strtoupper(substr((string) $this->title, 0, 2));
    }
}
