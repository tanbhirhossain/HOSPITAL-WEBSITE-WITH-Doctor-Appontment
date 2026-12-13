<?php

namespace Modules\FRONTEND\Support;

use Modules\FRONTEND\Models\HomeCollection;

/**
 * Shapes a home collection row for the admin table.
 *
 * Kept out of the controller so the same shape can be reused by the detail
 * panel and, later, an export.
 */
class HomeCollectionPresenter
{
    /** @return array<string, mixed> */
    public function row(HomeCollection $row): array
    {
        return [
            'id' => $row->id,
            'reference' => $row->reference(),
            'name' => $row->name,
            'phone' => $row->phone,
            'email' => $row->email,
            'age' => $row->age,
            'gender' => $row->gender,
            'address' => $row->address,
            'area' => $row->area,
            'city' => $row->city,
            'date' => $row->preferred_date?->toDateString(),
            'date_human' => $row->preferred_date?->format('D, d M Y'),
            'slot' => $row->preferred_slot,
            'slot_label' => $row->slotLabel(),
            'test_type' => $row->test_type,
            'test_label' => $row->test_type
                ? (HomeCollection::TEST_TYPES[$row->test_type] ?? $row->test_type)
                : null,
            'notes' => $row->notes,
            'status' => $row->status,
            'admin_note' => $row->admin_note,
            'rejection_reason' => $row->rejection_reason,
            'created_at_human' => $row->created_at?->diffForHumans(),
            'notified_at' => $row->notified_at?->toDateTimeString(),
            'patient_notified' => $row->patient_notified_at !== null,
            'can_confirm' => $row->canBeConfirmed(),
            'can_complete' => $row->canBeCompleted(),
            'can_reject' => in_array($row->status, [HomeCollection::PENDING, HomeCollection::CONFIRMED], true),
        ];
    }
}
