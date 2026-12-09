<?php

namespace Modules\APPOINTMENT\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\APPOINTMENT\Exceptions\FeeException;
use Modules\APPOINTMENT\Interfaces\FeeCollectionRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\FeePolicy;
use Modules\DOCTOR\Models\Doctor;

/**
 * Takes and voids visiting / reporting fees at the desk.
 *
 * The listed amount is snapshotted from the doctor unless the clerk
 * types a different figure. Paid is always amount minus discount.
 */
class FeeCollectionService
{
    public function __construct(
        private readonly FeeCollectionRepositoryInterface $collections,
        private readonly Clock $clock,
    ) {}

    /**
     * @param  array{fee_type?: string, amount?: float|int|string|null, discount?: float|int|string|null, payment_method?: string, notes?: string|null}  $input
     */
    public function collectFromAppointment(Appointment $appointment, array $input, User $clerk): FeeCollection
    {
        return DB::transaction(function () use ($appointment, $input, $clerk): FeeCollection {
            $this->collections->lockAppointment((int) $appointment->id);

            $locked = Appointment::query()->whereKey($appointment->id)->firstOrFail();

            if (! in_array($locked->status, [Appointment::CONFIRMED, Appointment::COMPLETED], true)) {
                throw FeeException::notCollectable();
            }

            if ($this->collections->paidForAppointment((int) $locked->id)) {
                throw FeeException::alreadyCollected();
            }

            $locked->loadMissing('doctor');

            return $this->write(
                doctor: $locked->doctor ?? $this->doctor((int) $locked->doctor_id),
                input: $input,
                clerk: $clerk,
                appointment: $locked,
            );
        });
    }

    /**
     * Walk-in who did not book, or a collection typed from the till.
     *
     * @param  array{doctor_id: int, name: string, phone: string, fee_type?: string, amount?: float|int|string|null, discount?: float|int|string|null, payment_method?: string, notes?: string|null}  $input
     */
    public function collectWalkIn(array $input, User $clerk): FeeCollection
    {
        return DB::transaction(function () use ($input, $clerk): FeeCollection {
            return $this->write(
                doctor: $this->doctor((int) $input['doctor_id']),
                input: $input,
                clerk: $clerk,
                appointment: null,
                patientName: (string) $input['name'],
                phone: (string) $input['phone'],
            );
        });
    }

    public function void(FeeCollection $collection, User $clerk, ?string $reason = null): FeeCollection
    {
        if ($collection->isVoided()) {
            throw FeeException::alreadyVoided();
        }

        $collection->fill([
            'status' => FeeCollection::VOIDED,
            'voided_by' => $clerk->id,
            'voided_at' => $this->clock->now(),
            'void_reason' => $reason,
        ])->save();

        return $collection->refresh();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function write(
        Doctor $doctor,
        array $input,
        User $clerk,
        ?Appointment $appointment,
        ?string $patientName = null,
        ?string $phone = null,
    ): FeeCollection {
        $type = (string) ($input['fee_type'] ?? '');

        if (! FeePolicy::isValidType($type)) {
            $type = FeePolicy::defaultType($appointment?->patient_type);
        }

        $method = (string) ($input['payment_method'] ?? FeePolicy::CASH);

        if (! FeePolicy::isValidMethod($method)) {
            $method = FeePolicy::CASH;
        }

        $listed = $input['amount'] ?? null;
        $amount = $listed === null || $listed === ''
            ? $doctor->feeFor($type)
            : (float) $listed;

        if ($amount === null) {
            throw FeeException::amountRequired();
        }

        $settled = FeePolicy::settle((float) $amount, (float) ($input['discount'] ?? 0));

        $collection = FeeCollection::query()->create([
            'appointment_id' => $appointment?->id,
            'doctor_id' => $doctor->id,
            'patient_name' => $patientName ?? (string) $appointment?->name,
            'phone' => $phone ?? (string) $appointment?->phone,
            'serial' => $appointment?->serial,
            'fee_type' => $type,
            'amount' => $settled['amount'],
            'discount' => $settled['discount'],
            'paid' => $settled['paid'],
            'method' => $method,
            'status' => FeeCollection::PAID,
            'collected_by' => $clerk->id,
            'collected_at' => $this->clock->now(),
            'notes' => $input['notes'] ?? null,
        ]);

        $collection->issueReceiptNumber();

        return $collection->refresh()->load(['doctor.department', 'collector']);
    }

    private function doctor(int $id): Doctor
    {
        return Doctor::query()->findOrFail($id);
    }
}
