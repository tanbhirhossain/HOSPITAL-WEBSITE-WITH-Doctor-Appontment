<?php

namespace Modules\DOCTOR\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\DOCTOR\Database\Factories\DoctorRestFactory;

/**
 * A period during which a doctor does not consult.
 *
 * Deliberately date-ranged rather than one row per day: a fortnight of
 * leave is one record, and DoctorRestCalendar expands ranges into the
 * individual dates the slot engine actually asks about.
 */
class DoctorRest extends Model
{
    /** @use HasFactory<DoctorRestFactory> */
    use HasFactory;

    /**
     * Absence kinds a hospital actually uses. Hajj and Umrah are here
     * because they are multi-week absences that recur in this context;
     * treating them as generic "leave" loses information the booking
     * calendar could show a patient.
     *
     * Kept on the model (not an enum column) so adding one is a code
     * change, not a migration.
     *
     * @var array<int, string>
     */
    public const TYPES = ['leave', 'emergency', 'holiday', 'hajj', 'umrah', 'abroad', 'other'];

    protected $fillable = [
        'doctor_id',
        'start_date',
        'end_date',
        'type',
        'reason',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    protected $attributes = [
        'type' => 'leave',
        'is_active' => true,
    ];

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Does this absence cover a given date?
     *
     * A null end_date means "from start_date onward", which is how an
     * open-ended absence (long-term sick, indefinite travel) is recorded.
     */
    public function coversDate(Carbon|string $date): bool
    {
        $day = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();

        $from = $this->start_date?->startOfDay();

        if ($from === null || $day->lessThan($from)) {
            return false;
        }

        $to = $this->end_date?->startOfDay();

        return $to === null || $day->lessThanOrEqualTo($to);
    }

    /** Inclusive number of days this absence spans. */
    public function lengthInDays(): int
    {
        $from = $this->start_date?->startOfDay();

        if ($from === null) {
            return 0;
        }

        $to = $this->end_date?->startOfDay() ?? $from;

        return (int) $from->diffInDays($to) + 1;
    }

    /**
     * Human-readable label for lists, e.g. "10 Mar – 24 Mar (Hajj)".
     */
    public function getPeriodAttribute(): string
    {
        $from = $this->start_date?->format('d M Y') ?? '—';
        $to = $this->end_date?->format('d M Y');

        return $to === null ? "{$from} onward" : "{$from} – {$to}";
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeOptions()[$this->type] ?? (string) $this->type;
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            'leave' => 'Leave',
            'emergency' => 'Emergency',
            'holiday' => 'Public holiday',
            'hajj' => 'Hajj',
            'umrah' => 'Umrah',
            'abroad' => 'Abroad',
            'other' => 'Other',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForDoctor(Builder $query, ?int $doctorId): Builder
    {
        return $doctorId ? $query->where('doctor_id', $doctorId) : $query;
    }

    /**
     * Rows whose range intersects [from, to].
     *
     * Overlap needs three cases, not one:
     *   - the absence starts inside the window
     *   - the absence ends inside the window
     *   - the absence spans the whole window
     * An absence with a null end_date is open-ended, so it is covered by
     * the first case as soon as it starts before the window closes.
     */
    public function scopeCovering(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->where('start_date', '<=', $to->toDateString())
            ->where(function (Builder $inner) use ($from): void {
                $inner->whereNull('end_date')
                    ->orWhere('end_date', '>=', $from->toDateString());
            });
    }

    protected static function newFactory(): Factory
    {
        return DoctorRestFactory::new();
    }
}
