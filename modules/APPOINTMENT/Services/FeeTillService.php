<?php

namespace Modules\APPOINTMENT\Services;

use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\APPOINTMENT\Interfaces\FeeCollectionRepositoryInterface;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Support\FeePolicy;
use Modules\APPOINTMENT\Support\FeePresenter;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Support\PageContent;

/**
 * Today's till: receipts taken on one calendar day.
 */
class FeeTillService
{
    public function __construct(
        private readonly FeeCollectionRepositoryInterface $collections,
        private readonly BookingLookupInterface $lookup,
        private readonly FeePresenter $presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?int $doctorId, string $day, ?string $status = null): array
    {
        $all = $this->collections->onDay($doctorId, $day, null);
        $visible = $status
            ? $all->where('status', $status)->values()
            : $all;

        $paid = $all->filter(fn (FeeCollection $row): bool => $row->isPaid());

        return [
            'doctors' => $this->lookup->doctorNames(),
            'doctor_fees' => $this->doctorFees(),
            'doctor_id' => $doctorId,
            'day' => $day,
            'status' => $status,
            'fee_types' => FeePolicy::TYPES,
            'payment_methods' => FeePolicy::METHODS,
            'type_labels' => FeePolicy::TYPE_LABELS,
            'method_labels' => FeePolicy::METHOD_LABELS,
            'summary' => [
                'receipts' => $paid->count(),
                'visiting_total' => round((float) $paid->where('fee_type', FeePolicy::VISITING)->sum('paid'), 2),
                'reporting_total' => round((float) $paid->where('fee_type', FeePolicy::REPORTING)->sum('paid'), 2),
                'discount_total' => round((float) $paid->sum('discount'), 2),
                'net' => round((float) $paid->sum('paid'), 2),
                'voided' => $all->filter(fn (FeeCollection $row): bool => $row->isVoided())->count(),
            ],
            'rows' => $visible->map(fn (FeeCollection $row): array => $this->presenter->row($row))->values()->all(),
        ];
    }

    /**
     * Active doctors with listed visiting/reporting rates for the walk-in form.
     *
     * Kept on this service (not a repository method) so the till can fill
     * the amount field without expanding BookingLookup.
     *
     * @return array<int, array{id: int, name: string, visiting_fee: float|null, reporting_fee: float|null}>
     */
    private function doctorFees(): array
    {
        if (! PageContent::tableReady('doctors')) {
            return [];
        }

        return Doctor::query()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'visiting_fee' => $doctor->feeFor(FeePolicy::VISITING),
                'reporting_fee' => $doctor->feeFor(FeePolicy::REPORTING),
            ])
            ->values()
            ->all();
    }
}
