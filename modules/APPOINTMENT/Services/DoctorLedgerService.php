<?php

namespace Modules\APPOINTMENT\Services;

use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\APPOINTMENT\Interfaces\FeeCollectionRepositoryInterface;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Support\FeePolicy;
use Modules\APPOINTMENT\Support\FeePresenter;
use Modules\DOCTOR\Models\Doctor;

/**
 * Actual money taken for one doctor over a date range.
 *
 * Distinct from the serial report, which only estimates collection from
 * the listed fee times confirmed visits.
 */
class DoctorLedgerService
{
    public function __construct(
        private readonly FeeCollectionRepositoryInterface $collections,
        private readonly BookingLookupInterface $lookup,
        private readonly FeePresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?int $doctorId, string $from, string $to): array
    {
        $doctor = $doctorId ? Doctor::query()->with('department')->find($doctorId) : null;
        $rows = $doctor
            ? $this->collections->forDoctorBetween((int) $doctor->id, $from, $to)
            : collect();

        $paid = $rows->filter(fn (FeeCollection $row): bool => $row->isPaid());
        $voided = $rows->filter(fn (FeeCollection $row): bool => $row->isVoided());

        $visiting = $paid->where('fee_type', FeePolicy::VISITING);
        $reporting = $paid->where('fee_type', FeePolicy::REPORTING);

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
                'visiting_fee' => $doctor->feeFor(FeePolicy::VISITING),
                'reporting_fee' => $doctor->feeFor(FeePolicy::REPORTING),
            ],
            'summary' => [
                'receipts' => $paid->count(),
                'voided' => $voided->count(),
                'visiting_count' => $visiting->count(),
                'reporting_count' => $reporting->count(),
                'visiting_total' => round((float) $visiting->sum('paid'), 2),
                'reporting_total' => round((float) $reporting->sum('paid'), 2),
                'discount_total' => round((float) $paid->sum('discount'), 2),
                'gross' => round((float) $paid->sum('amount'), 2),
                'net' => round((float) $paid->sum('paid'), 2),
                'voided_total' => round((float) $voided->sum('paid'), 2),
            ],
            'rows' => $rows->map(fn (FeeCollection $row): array => $this->presenter->row($row))->values()->all(),
        ];
    }
}
