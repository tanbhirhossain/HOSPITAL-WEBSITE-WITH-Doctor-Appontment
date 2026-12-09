<?php

namespace Modules\APPOINTMENT\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\SerialPolicy;
use Modules\APPOINTMENT\Support\TransitionRegistry;
use Modules\CORE\Support\Services\BaseService;

/**
 * The appointment lifecycle: booking, then moving a booking between
 * states.
 *
 * State changes are data, not branching. Each legal move is an
 * AppointmentTransition that declares the statuses it accepts, so adding
 * a state means adding a class rather than editing this one. The service
 * owns only the parts that are genuinely shared: guarding the move and
 * writing the result.
 *
 * Creation re-checks the slot at the moment of booking rather than
 * trusting what the browser was shown, because two people can reach the
 * same slot at the same time.
 */
class AppointmentService extends BaseService
{
    public function __construct(
        AppointmentRepositoryInterface $repository,
        private readonly SlotService $slots,
        private readonly TransitionRegistry $transitions,
        private readonly Clock $clock,
        private readonly SerialService $serials,
    ) {
        parent::__construct($repository);
    }

    /**
     * Book a slot. The slot is re-checked here; the browser's view of it
     * may be stale.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AppointmentException
     */
    public function book(array $data): Appointment
    {
        $doctorId = (int) $data['doctor_id'];
        $date = (string) $data['appointment_date'];
        $start = (string) $data['slot_start'];

        $slot = $this->slots->find($doctorId, $date, $start);

        if ($slot === null) {
            throw AppointmentException::slotTaken();
        }

        if ($slot['status'] === SlotService::EXPIRED) {
            throw AppointmentException::slotExpired();
        }

        if ($slot['status'] !== SlotService::FREE) {
            throw AppointmentException::slotTaken();
        }

        return $this->create([
            'doctor_id' => $doctorId,
            'doctor_schedule_id' => $slot['schedule_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'consultation_type' => $data['consultation_type'] ?? 'in_person',
            'appointment_date' => $date,
            'appointment_time' => $start,
            'slot_start' => $slot['start'],
            'slot_end' => $slot['end'],
            'patient_type' => $data['patient_type'] ?? 'new',
            'status' => Appointment::PENDING,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Apply a named state change.
     *
     * @param  array<string, mixed>  $context  e.g. ['reason' => '...']
     *
     * @throws AppointmentException
     */
    public function transition(Appointment $appointment, string $name, array $context = []): Appointment
    {
        $transition = $this->transitions->get($name);

        if (! in_array($appointment->status, $transition->from(), true)) {
            throw AppointmentException::invalidTransition($appointment->status, $transition->to());
        }

        return $this->update($appointment, $transition->columns($appointment, $context));
    }

    /**
     * Approve a pending booking and issue its serial.
     *
     * The number is chosen here, not at public booking, so a request that
     * is later rejected never occupies the queue.
     *
     * @param  array{serial_mode?: string|null, serial?: int|null}  $options
     *
     * @throws AppointmentException
     */
    public function confirm(Appointment $appointment, array $options = []): Appointment
    {
        return DB::transaction(function () use ($appointment, $options): Appointment {
            $locked = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $mode = (string) ($options['serial_mode'] ?? '');
            $manual = array_key_exists('serial', $options) && $options['serial'] !== null
                ? (int) $options['serial']
                : null;

            $serial = $this->serials->assign($locked, $mode, $manual);

            return $this->transition($locked, 'confirm', [
                'serial' => $serial,
                'serial_mode' => SerialPolicy::isValid($mode) ? $mode : SerialPolicy::AUTO,
            ]);
        });
    }

    /** @throws AppointmentException */
    public function reject(Appointment $appointment, ?string $reason = null): Appointment
    {
        return $this->transition($appointment, 'reject', ['reason' => $reason]);
    }

    /** @throws AppointmentException */
    public function cancel(Appointment $appointment, ?string $reason = null): Appointment
    {
        return $this->transition($appointment, 'cancel', ['reason' => $reason]);
    }

    /** @throws AppointmentException */
    public function complete(Appointment $appointment): Appointment
    {
        return $this->transition($appointment, 'complete');
    }

    /** Put a cancelled or rejected booking back in the queue. */
    public function reopen(Appointment $appointment): Appointment
    {
        return $this->transition($appointment, 'reopen');
    }

    /** Whether the patient's slot has already passed. */
    public function isPast(Appointment $appointment): bool
    {
        if (! $appointment->appointment_date || ! $appointment->slot_end) {
            return false;
        }

        try {
            $endsAt = Carbon::createFromFormat(
                'Y-m-d H:i',
                $appointment->appointment_date->format('Y-m-d').' '.$appointment->slot_end,
            );
        } catch (\Throwable) {
            return false;
        }

        return $endsAt->lessThanOrEqualTo($this->clock->now());
    }
}
