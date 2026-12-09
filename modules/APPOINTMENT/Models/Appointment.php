<?php

namespace Modules\APPOINTMENT\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorSchedule;

/**
 * A booking against one generated time slot.
 *
 * A row means "this person asked for this slot". It starts `pending` and
 * is moved on by the hospital - confirmed, rejected or cancelled - so the
 * public form never implies a confirmed booking on its own.
 */
class Appointment extends Model
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';
    public const COMPLETED = 'completed';

    public const STATUSES = [
        self::PENDING,
        self::CONFIRMED,
        self::REJECTED,
        self::CANCELLED,
        self::COMPLETED,
    ];

    /**
     * Statuses that still occupy the slot they were booked against.
     *
     * Pending and confirmed hold the time until the hospital cancels or
     * rejects. Completed visits are done, so they no longer block the
     * slot (past times are already `expired` by the clock).
     */
    public const HOLDING_STATUSES = [
        self::PENDING,
        self::CONFIRMED,
    ];

    public const CONSULTATION_TYPES = ['in_person', 'online'];

    public const PATIENT_TYPES = ['new', 'returning'];

    protected $fillable = [
        'doctor_id',
        'doctor_schedule_id',
        'department_id',
        'name',
        'phone',
        'email',
        'consultation_type',
        'appointment_date',
        'appointment_time',
        'slot_start',
        'slot_end',
        'patient_type',
        'status',
        'serial',
        'serial_mode',
        'notes',
        'rejection_reason',
        'confirmed_at',
        'rejected_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'doctor_id' => 'integer',
            'doctor_schedule_id' => 'integer',
            'department_id' => 'integer',
            'appointment_date' => 'date:Y-m-d',
            'serial' => 'integer',
            'confirmed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'consultation_type' => 'in_person',
        'patient_type' => 'new',
        'status' => self::PENDING,
    ];

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<DoctorSchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }

    /** @return HasOne<FeeCollection, $this> */
    public function paidFee(): HasOne
    {
        return $this->hasOne(FeeCollection::class)->where('status', FeeCollection::PAID);
    }

    public function canCollectFee(): bool
    {
        return in_array($this->status, [self::CONFIRMED, self::COMPLETED], true);
    }

    /** Printed token shown to the patient, e.g. AMZ-2026-00042. */
    public function reference(): string
    {
        $year = $this->created_at?->format('Y') ?? date('Y');

        return sprintf('AMZ-%s-%05d', $year, (int) $this->id);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function holdsSlot(): bool
    {
        return in_array($this->status, self::HOLDING_STATUSES, true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function scopeForDoctor(Builder $query, ?int $doctorId): Builder
    {
        return $doctorId ? $query->where('doctor_id', $doctorId) : $query;
    }

    /** Only bookings that still occupy their slot. */
    public function scopeHolding(Builder $query): Builder
    {
        return $query->whereIn('status', self::HOLDING_STATUSES);
    }
}
