<?php

namespace Modules\FRONTEND\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A home sample collection request.
 *
 * Nothing here confirms a visit. A request arrives `pending`; the hospital
 * confirms it, and only then is the patient told a phlebotomist is coming.
 */
class HomeCollection extends Model
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const REJECTED = 'rejected';

    public const STATUSES = [
        self::PENDING,
        self::CONFIRMED,
        self::COMPLETED,
        self::CANCELLED,
        self::REJECTED,
    ];

    /**
     * The collection windows the public form offers.
     *
     * Morning slots are the only ones that can carry a fasting sample, so
     * they are listed first and the form defaults to the earliest.
     */
    public const SLOTS = [
        '07:00-09:00' => '7:00 – 9:00 AM',
        '09:00-11:00' => '9:00 – 11:00 AM',
        '11:00-13:00' => '11:00 AM – 1:00 PM',
        '15:00-17:00' => '3:00 – 5:00 PM',
        '17:00-19:00' => '5:00 – 7:00 PM',
    ];

    public const TEST_TYPES = [
        'routine' => 'Routine blood tests',
        'diabetes' => 'Diabetes profile',
        'cardiac' => 'Cardiac profile',
        'liver' => 'Liver function',
        'thyroid' => 'Thyroid profile',
        'package' => 'Health package — I will list it in the notes',
        'other' => 'Something else',
    ];

    protected $fillable = [
        'reference', 'name', 'phone', 'email', 'age', 'gender',
        'address', 'area', 'city',
        'preferred_date', 'preferred_slot',
        'test_type', 'notes',
        'status', 'admin_note', 'rejection_reason', 'assigned_to',
        'notified_at', 'confirmed_at', 'completed_at', 'cancelled_at', 'patient_notified_at',
        'handled_by', 'source',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'preferred_date' => 'date:Y-m-d',
            'assigned_to' => 'integer',
            'handled_by' => 'integer',
            'notified_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'patient_notified_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'status' => self::PENDING,
        'city' => 'Dhaka',
        'source' => 'web',
    ];

    /** Printed token shown to the patient, e.g. HSC-2026-00017. */
    public function reference(): string
    {
        return $this->reference ?: sprintf('HSC-%s-%05d', $this->created_at?->format('Y') ?? date('Y'), (int) $this->id);
    }

    public function slotLabel(): string
    {
        return self::SLOTS[$this->preferred_slot] ?? (string) $this->preferred_slot;
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function canBeConfirmed(): bool
    {
        return in_array($this->status, [self::PENDING, self::CANCELLED, self::REJECTED], true);
    }

    public function canBeCompleted(): bool
    {
        return $this->status === self::CONFIRMED;
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    /** Soonest visit first, which is the order a dispatcher works in. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('preferred_date')->orderBy('preferred_slot');
    }

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::PENDING => 'Pending',
            self::CONFIRMED => 'Confirmed',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
            self::REJECTED => 'Rejected',
        ];
    }
}
