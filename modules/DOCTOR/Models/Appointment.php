<?php

namespace Modules\DOCTOR\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A booking request made from the public profile.
 *
 * A row here means "this person asked for this slot", not "this slot is
 * theirs". Status starts at `pending` and is moved on by the hospital, so
 * the public form never implies confirmation.
 */
class Appointment extends Model
{
    public const CONSULTATION_TYPES = ['in_person', 'online'];

    public const PATIENT_TYPES = ['new', 'returning'];

    public const STATUSES = ['pending', 'confirmed', 'cancelled', 'completed'];

    protected $fillable = [
        'doctor_id',
        'name',
        'phone',
        'email',
        'consultation_type',
        'appointment_date',
        'appointment_time',
        'patient_type',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'doctor_id' => 'integer',
            'appointment_date' => 'date:Y-m-d',
        ];
    }

    protected $attributes = [
        'consultation_type' => 'in_person',
        'patient_type' => 'new',
        'status' => 'pending',
    ];

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeForDoctor(Builder $query, ?int $doctorId): Builder
    {
        return $doctorId ? $query->where('doctor_id', $doctorId) : $query;
    }
}
