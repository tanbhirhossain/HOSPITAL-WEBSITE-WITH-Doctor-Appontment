<?php

namespace Modules\SITE\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A single social profile shown in the footer.
 *
 * `platform` is one of the keys in self::PLATFORMS rather than a free
 * string: the footer needs to pick an icon and an accessible label from
 * it, so an unknown value would render a link with no name.
 */
class SocialLink extends Model
{
    protected $fillable = [
        'platform',
        'label',
        'url',
        'sort_order',
        'is_active',
    ];

    /** platform key => [display label, icon glyph used by the footer] */
    public const PLATFORMS = [
        'facebook' => ['Facebook', 'f'],
        'instagram' => ['Instagram', '\u25ce'],
        'x' => ['X', '\u{1D54F}'],
        'linkedin' => ['LinkedIn', 'in'],
        'youtube' => ['YouTube', '\u25b6'],
    ];

    protected function casts(): array
    {
        return [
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

    /** Falls back to the platform's own name when no custom label is set. */
    public function displayLabel(): string
    {
        return $this->label ?: (self::PLATFORMS[$this->platform][0] ?? (string) $this->platform);
    }

    public function glyph(): string
    {
        return self::PLATFORMS[$this->platform][1] ?? '#';
    }
}
