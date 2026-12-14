<?php

namespace Modules\DOCTOR\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;
use Modules\CORE\Models\SeoMetaData;
use Modules\CORE\Support\MediaCollection;
use Modules\CORE\Support\RegistersImageConversions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Modules\DOCTOR\Database\Factories\DoctorFactory;

class Doctor extends Model implements HasMedia
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;
    use InteractsWithMedia;
    use RegistersImageConversions;

    protected $fillable = [
        'department_id',
        'name',
        'slug',
        'designation',
        'bmdc_reg_no',
        'gender',
        'specialty',
        'qualification',
        'experience',
        'hospital_name',
        'location',
        'consultation_fee',
        'visiting_fee',
        'reporting_fee',
        'profile_photo',
        'bio',
        'experience_years',
        'rating',
        'reviews_count',
        'social_links',
        'is_featured',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'experience_years' => 'integer',
            'sort_order' => 'integer',
            'consultation_fee' => 'decimal:2',
            'visiting_fee' => 'decimal:2',
            'reporting_fee' => 'decimal:2',
            'reviews_count' => 'integer',
            'rating' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected $attributes = [
        'hospital_name' => 'AMZ Hospital Ltd.',
        'location' => 'AMZ Hospital, Dhaka',
        'rating' => 5.00,
        'is_active' => true,
        'is_featured' => false,
    ];

    public function registerMediaCollections(): void
    {
        // One photograph per doctor. Replacing it drops the previous file.
        $this->addMediaCollection(MediaCollection::PHOTO)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

        $this->addMediaCollection(MediaCollection::GALLERY)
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
        static::saving(function (self $doctor): void {
            if (blank($doctor->slug)) {
                $doctor->slug = Str::slug($doctor->name);
            }

            // visiting_fee is the canonical new-patient rate. Keep the
            // older consultation_fee column in step so existing reports
            // still read a value.
            if ($doctor->visiting_fee === null && $doctor->consultation_fee !== null) {
                $doctor->visiting_fee = $doctor->consultation_fee;
            }

            if ($doctor->visiting_fee !== null) {
                $doctor->consultation_fee = $doctor->visiting_fee;
            }
        });
    }

    /**
     * Listed charge for a visit type. `reporting` is the follow-up rate;
     * anything else is the visiting fee.
     */
    public function feeFor(string $type): ?float
    {
        $raw = $type === 'reporting'
            ? $this->reporting_fee
            : ($this->visiting_fee ?? $this->consultation_fee);

        return $raw === null ? null : (float) $raw;
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<DoctorExpertise, $this>
     */
    public function expertises(): HasMany
    {
        return $this->hasMany(DoctorExpertise::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<DoctorSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetaData::class, 'seoable');
    }

    /**
     * Always hand the UI a usable image, even when no photo was uploaded.
     *
     * @return Attribute<string, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(function (): string {
            // An uploaded photograph wins; the URL column is the fallback
            // for records that were created before the media library.
            if ($this->hasMedia(MediaCollection::PHOTO)) {
                return $this->getFirstMediaUrl(MediaCollection::PHOTO);
            }

            return filled($this->profile_photo)
                ? (string) $this->profile_photo
                : $this->monogramDataUri();
        });
    }

    /**
     * Stand-in portrait for a consultant with no photograph on file.
     *
     * Built here rather than fetched from a placeholder service. The previous
     * fallback pointed at ui-avatars.com, so a filtered network or a blocked
     * host rendered a broken image instead of a face, and the roster quietly
     * depended on a third party to display. A data URI cannot fail that way.
     *
     * Two initials on the brand teal, sized like a portrait so the card grid
     * keeps its rhythm.
     */
    protected function monogramDataUri(): string
    {
        $initials = $this->initials ?: 'DR';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" viewBox="0 0 256 256">'
            .'<rect width="256" height="256" fill="#0d9488"/>'
            .'<text x="50%" y="50%" dy="0.36em" text-anchor="middle"'
            .' font-family="Georgia, DejaVu Serif, serif" font-size="96"'
            .' font-weight="600" fill="#ffffff">'.htmlspecialchars($initials, ENT_XML1).'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Two letters to stand in for a portrait.
     *
     * Titles come first in almost every name here, so a naive first-two-words
     * rule gave "Professor Dr. Kawsar Bhuiyan" a portrait reading "PD". The
     * honorifics are dropped before the initials are taken, and a single-word
     * name falls back to its first two letters rather than one.
     */
    public function getInitialsAttribute(): string
    {
        $honorifics = [
            'professor', 'prof', 'dr', 'doctor', 'brigadier', 'general', 'major',
            'lt', 'col', 'colonel', 'asso', 'associate', 'asst', 'assistant',
            'mr', 'mrs', 'ms', 'sir',
            // Md./Mohammad is a prefix here, not a surname - leaving it in gave
            // "Dr. Md. Emran Ali" the monogram "MA" instead of "EA".
            'md', 'mohammad', 'muhammad', 'mst', 'sk', 'muhammad'
        ];

        $words = str($this->name)
            ->replace('.', ' ')
            ->explode(' ')
            ->map(fn (string $part): string => trim($part))
            ->reject(fn (string $part): bool => $part === '')
            ->reject(fn (string $part): bool => in_array(mb_strtolower($part), $honorifics, true))
            ->values();

        if ($words->isEmpty()) {
            return 'DR';
        }

        if ($words->count() === 1) {
            return mb_strtoupper(mb_substr($words->first(), 0, 2));
        }

        // First and last meaningful word: "Kawsar Bhuiyan" -> KB.
        return mb_strtoupper(mb_substr($words->first(), 0, 1).mb_substr($words->last(), 0, 1));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInDepartment(Builder $query, ?int $departmentId): Builder
    {
        return $departmentId ? $query->where('department_id', $departmentId) : $query;
    }

    /**
     * The consultant order used on every public surface.
     *
     * Departments are shown in `departments.sort_order`; inside a department
     * the doctors follow their own `sort_order`. `by_all` produces the flat
     * "every doctor, department after department" list, and `within` is the
     * same thing scoped to one department. NULLs sort last so a doctor added
     * through the admin form never jumps ahead of a ranked one.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByRaw('doctors.sort_order IS NULL')
            ->orderBy('doctors.sort_order')
            ->orderBy('doctors.name');
    }

    /**
     * Flat list: department order first, then the doctor's order inside it.
     *
     * Kept as one scope so "whole list wise, then department wise" is defined
     * once instead of being re-guessed at each call site.
     */
    public function scopeOrderedByDepartment(Builder $query): Builder
    {
        return $query
            ->orderBy(
                Department::query()
                    ->select('sort_order')
                    ->whereColumn('departments.id', 'doctors.department_id')
                    ->limit(1),
            )
            ->orderBy(
                Department::query()
                    ->select('title')
                    ->whereColumn('departments.id', 'doctors.department_id')
                    ->limit(1),
            )
            ->orderByRaw('doctors.sort_order IS NULL')
            ->orderBy('doctors.sort_order')
            ->orderBy('doctors.name');
    }

    public function getExpertisesCountAttribute(): int
    {
        return $this->expertises_count ?? $this->expertises()->count();
    }

    public function getSchedulesCountAttribute(): int
    {
        return $this->schedules_count ?? $this->schedules()->count();
    }

    protected static function newFactory(): Factory
    {
        return DoctorFactory::new();
    }
}
