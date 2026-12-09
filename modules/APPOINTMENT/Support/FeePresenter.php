<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Models\FeeCollection;

/**
 * Shapes a receipt for the till, the print page and the ledger.
 */
class FeePresenter
{
    /** @return array<string, mixed> */
    public function row(FeeCollection $collection): array
    {
        return [
            'id' => $collection->id,
            'receipt_no' => $collection->receipt_no,
            'appointment_id' => $collection->appointment_id,
            'doctor_id' => $collection->doctor_id,
            'doctor' => $collection->doctor?->name,
            'department' => $collection->doctor?->department?->title,
            'specialty' => $collection->doctor?->specialty,
            'hospital' => $collection->doctor?->hospital_name ?: 'AMZ Hospital Ltd.',
            'patient_name' => $collection->patient_name,
            'phone' => $collection->phone,
            'serial' => $collection->serial,
            'fee_type' => $collection->fee_type,
            'fee_type_label' => $collection->typeLabel(),
            'amount' => (float) $collection->amount,
            'discount' => (float) $collection->discount,
            'paid' => (float) $collection->paid,
            'method' => $collection->method,
            'method_label' => $collection->methodLabel(),
            'status' => $collection->status,
            'collected_at' => $collection->collected_at?->toDateTimeString(),
            'collected_at_human' => $collection->collected_at?->format('d M Y, h:i A'),
            'collected_on' => $collection->collected_at?->toDateString(),
            'collected_by' => $collection->collector?->name,
            'voided_at_human' => $collection->voided_at?->format('d M Y, h:i A'),
            'void_reason' => $collection->void_reason,
            'notes' => $collection->notes,
        ];
    }
}
