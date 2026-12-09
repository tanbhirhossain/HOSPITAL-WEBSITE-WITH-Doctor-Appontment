<?php

namespace Modules\APPOINTMENT\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\APPOINTMENT\Support\FeePolicy;
use Modules\DOCTOR\Models\Doctor;

/**
 * A visiting or reporting fee taken at the front desk.
 *
 * The doctor's current rate is snapshotted onto the row so a later
 * price change does not rewrite history. Voiding keeps the receipt
 * on the ledger and frees the appointment for a fresh collection.
 */
class FeeCollection extends Model
{
    public const PAID = 'paid';

    public const VOIDED = 'voided';

    protected $table = 'appointment_fee_collections';

    protected $fillable = [
        'appointment_id',
        'doctor_id',
        'patient_name',
        'phone',
        'serial',
        'fee_type',
        'amount',
        'discount',
        'paid',
        'method',
        'receipt_no',
        'status',
        'collected_by',
        'collected_at',
        'voided_by',
        'voided_at',
        'void_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'appointment_id' => 'integer',
            'doctor_id' => 'integer',
            'serial' => 'integer',
            'amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'paid' => 'decimal:2',
            'collected_by' => 'integer',
            'collected_at' => 'datetime',
            'voided_by' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'status' => self::PAID,
        'discount' => 0,
        'method' => FeePolicy::CASH,
    ];

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    /** @return BelongsTo<User, $this> */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function isVoided(): bool
    {
        return $this->status === self::VOIDED;
    }

    public function typeLabel(): string
    {
        return FeePolicy::typeLabel((string) $this->fee_type);
    }

    public function methodLabel(): string
    {
        return FeePolicy::methodLabel((string) $this->method);
    }

    public function issueReceiptNumber(): void
    {
        if ($this->receipt_no) {
            return;
        }

        $year = $this->collected_at?->format('Y') ?? date('Y');

        $this->forceFill([
            'receipt_no' => sprintf('AMZ-R-%s-%05d', $year, (int) $this->id),
        ])->save();
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::PAID);
    }
}
