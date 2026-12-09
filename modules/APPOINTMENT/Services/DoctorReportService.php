<?php

namespace Modules\APPOINTMENT\Services;

use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Support\AppointmentPresenter;
use Modules\DOCTOR\Models\Doctor;

/**
 * Doctor-wise booking sheet for a date range.
 *
 * Built for the front desk: serial list, status counts, visit mix, and
 * an expected-collection figure when the doctor has a consultation fee.
 */
class DoctorReportService
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly BookingLookupInterface $lookup,
        private readonly AppointmentPresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?int $doctorId, string $from, string $to): array
    {
        $doctor = $doctorId ? Doctor::query()->with('department')->find($doctorId) : null;
        $rows = $doctor
            ? $this->appointments->forDoctorBetween((int) $doctor->id, $from, $to)
            : collect();

        $counts = array_fill_keys(Appointment::STATUSES, 0);
        $inPerson = 0;
        $online = 0;
        $billable = 0;

        foreach ($rows as $appointment) {
            $status = (string) $appointment->status;
            if (isset($counts[$status])) {
                $counts[$status]++;
            }

            if ($appointment->consultation_type === 'online') {
                $online++;
            } else {
                $inPerson++;
            }

            if (in_array($status, [Appointment::CONFIRMED, Appointment::COMPLETED], true)) {
                $billable++;
            }
        }

        $fee = $doctor?->feeFor('visiting');

        return [
            'doctors' => $this->lookup->doctorNames(),
            'doctor_id' => $doctor?->id,
            'from' => $from,
            'to' => $to,
            'doctor' => $doctor === null ? null : [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'department' => $doctor->department?->title,
                'consultation_fee' => $fee,
            ],
            'summary' => [
                'total' => $rows->count(),
                'pending' => $counts[Appointment::PENDING],
                'confirmed' => $counts[Appointment::CONFIRMED],
                'completed' => $counts[Appointment::COMPLETED],
                'cancelled' => $counts[Appointment::CANCELLED],
                'rejected' => $counts[Appointment::REJECTED],
                'in_person' => $inPerson,
                'online' => $online,
                'billable' => $billable,
                'expected_collection' => $fee === null ? null : round($fee * $billable, 2),
            ],
            'rows' => $rows->map(fn (Appointment $appointment): array => $this->presenter->row($appointment))->values()->all(),
        ];
    }
}
