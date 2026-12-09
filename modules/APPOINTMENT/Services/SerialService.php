<?php

namespace Modules\APPOINTMENT\Services;

use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\SerialPolicy;

/**
 * Issues the queue number for one doctor on one date.
 *
 * Auto takes max(existing)+1 (or the hospital's starting number). Manual
 * accepts a clerk-typed value so a walk-in who already holds a paper
 * token can keep it. Cancelled and rejected rows drop their serial so
 * the number can be issued again the same day.
 */
class SerialService
{
    /** @var array<string, int> */
    private array $nextCache = [];

    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentDesk $desk,
    ) {}

    public function defaultMode(): string
    {
        return $this->desk->defaultMode();
    }

    public function next(int $doctorId, string $date): int
    {
        $key = $doctorId.'|'.$date;

        return $this->nextCache[$key] ??= $this->computeNext($doctorId, $date);
    }

    /**
     * Pick the serial for this booking. Locks the doctor's day so two
     * clerks confirming at once cannot issue the same number.
     */
    public function assign(Appointment $appointment, string $mode, ?int $manual): int
    {
        $doctorId = (int) $appointment->doctor_id;
        $date = $appointment->appointment_date?->format('Y-m-d');

        if ($doctorId < 1 || $date === null) {
            throw AppointmentException::serialRequired();
        }

        $this->appointments->lockDay($doctorId, $date);

        $mode = SerialPolicy::isValid($mode) ? $mode : SerialPolicy::AUTO;

        if ($mode === SerialPolicy::MANUAL) {
            if ($manual === null || $manual < 1) {
                throw AppointmentException::serialRequired();
            }

            if ($this->appointments->serialTaken($doctorId, $date, $manual, $appointment->id)) {
                throw AppointmentException::serialTaken($manual);
            }

            $this->forget($doctorId, $date);

            return $manual;
        }

        $serial = $this->computeNext($doctorId, $date);
        $this->forget($doctorId, $date);

        return $serial;
    }

    public function forget(int $doctorId, string $date): void
    {
        unset($this->nextCache[$doctorId.'|'.$date]);
    }

    private function computeNext(int $doctorId, string $date): int
    {
        $start = $this->desk->serialStart();
        $max = $this->appointments->maxSerial($doctorId, $date);

        return max($start, ($max ?? ($start - 1)) + 1);
    }
}
