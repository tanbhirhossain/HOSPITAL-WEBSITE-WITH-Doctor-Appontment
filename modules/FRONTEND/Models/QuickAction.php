<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A shortcut tile layered over the homepage hero. */
class QuickAction extends Model
{
    protected $fillable = [
        'label',
        'url',
        'icon',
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

    /**
     * The label is authored with an explicit line break so the card keeps
     * its two-line rhythm on desktop.
     *
     * @return array<int, string>
     */
    public function getLabelLinesAttribute(): array
    {
        return preg_split('/\s*\|\s*/', (string) $this->label) ?: [$this->label];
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
