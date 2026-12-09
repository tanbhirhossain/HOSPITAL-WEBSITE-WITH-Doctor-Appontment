<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Services\SerialService;

/**
 * Shapes an appointment for the admin table.
 *
 * This mapping used to be an inline closure in AppointmentController. It
 * is presentation, not transport, so the controller no longer carries it.
 *
 * @return array<string, mixed>
 */
class AppointmentPresenter
{
    public function __construct(
        private readonly SerialService $serials,
    ) {}

    public function row(Appointment $appointment): array
    {
        $date = $appointment->appointment_date?->format('Y-m-d');

        return [
            'id' => $appointment->id,
            'reference' => $appointment->reference(),
            'name' => $appointment->name,
            'phone' => $appointment->phone,
            'email' => $appointment->email,
            'doctor' => $appointment->doctor?->name,
            'doctor_id' => $appointment->doctor_id,
            'date' => $date,
            'date_human' => $appointment->appointment_date?->format('D, d M Y'),
            'slot' => $appointment->slot_start,
            'slot_label' => $this->slotLabel($appointment),
            'consultation_type' => $appointment->consultation_type,
            'status' => $appointment->status,
            'serial' => $appointment->serial,
            'serial_mode' => $appointment->serial_mode,
            'suggested_serial' => $this->suggestedSerial($appointment, $date),
            'notes' => $appointment->notes,
            'rejection_reason' => $appointment->rejection_reason,
            'created_at_human' => $appointment->created_at?->diffForHumans(),
            'patient_type' => $appointment->patient_type,
            'visiting_fee' => $appointment->doctor?->feeFor('visiting'),
            'reporting_fee' => $appointment->doctor?->feeFor('reporting'),
            'can_collect_fee' => $appointment->canCollectFee() && $appointment->paidFee === null,
            'fee' => $this->feeSummary($appointment),
        ];
    }

    /** A compact payload for the printed token. */
    public function token(Appointment $appointment): array
    {
        $row = $this->row($appointment);

        return [
            ...$row,
            'hospital' => $appointment->doctor?->hospital_name ?: 'AMZ Hospital Ltd.',
            'department' => $appointment->doctor?->department?->title,
            'specialty' => $appointment->doctor?->specialty,
        ];
    }

    private function suggestedSerial(Appointment $appointment, ?string $date): ?int
    {
        if ($appointment->status !== Appointment::PENDING || ! $appointment->doctor_id || $date === null) {
            return $appointment->serial;
        }

        return $this->serials->next((int) $appointment->doctor_id, $date);
    }

    /** @return array<string, mixed>|null */
    private function feeSummary(Appointment $appointment): ?array
    {
        $fee = $appointment->paidFee;

        if ($fee === null) {
            return null;
        }

        return [
            'id' => $fee->id,
            'receipt_no' => $fee->receipt_no,
            'paid' => (float) $fee->paid,
            'fee_type' => $fee->fee_type,
            'status' => $fee->status,
        ];
    }

    private function slotLabel(Appointment $appointment): string
    {
        if ($appointment->slot_start) {
            return date('h:i A', strtotime((string) $appointment->slot_start));
        }

        return $appointment->appointment_time ?: '—';
    }
}
