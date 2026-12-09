<?php

namespace Modules\APPOINTMENT\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Support\FeePolicy;

/**
 * User-wise and daily fee summaries.
 *
 * Reads the collection table directly so existing till/ledger repositories
 * stay focused on a single day's till and a single doctor's ledger.
 */
class CollectionReportService
{
    /**
     * @return array<string, mixed>
     */
    public function userWise(string $from, string $to, ?int $userId = null): array
    {
        $rows = FeeCollection::query()
            ->with(['collector', 'doctor'])
            ->whereDate('collected_at', '>=', $from)
            ->whereDate('collected_at', '<=', $to)
            ->when($userId, fn ($query) => $query->where('collected_by', $userId))
            ->orderBy('collected_at')
            ->get();

        $paid = $rows->filter(fn (FeeCollection $row): bool => $row->isPaid());

        $groups = $paid
            ->groupBy(fn (FeeCollection $row): int => (int) ($row->collected_by ?: 0))
            ->map(function ($items, $collectorId) {
                $first = $items->first();
                $name = $first?->collector?->name ?: 'Unassigned';

                return [
                    'user_id' => (int) $collectorId,
                    'user_name' => $name,
                    'receipts' => $items->count(),
                    'visiting_total' => round((float) $items->where('fee_type', FeePolicy::VISITING)->sum('paid'), 2),
                    'reporting_total' => round((float) $items->where('fee_type', FeePolicy::REPORTING)->sum('paid'), 2),
                    'discount_total' => round((float) $items->sum('discount'), 2),
                    'net' => round((float) $items->sum('paid'), 2),
                ];
            })
            ->sortByDesc('net')
            ->values()
            ->all();

        return [
            'from' => $from,
            'to' => $to,
            'user_id' => $userId,
            'users' => $this->collectors(),
            'summary' => [
                'receipts' => $paid->count(),
                'net' => round((float) $paid->sum('paid'), 2),
                'voided' => $rows->filter(fn (FeeCollection $row): bool => $row->isVoided())->count(),
            ],
            'groups' => $groups,
            'rows' => $rows->map(fn (FeeCollection $row): array => $this->row($row))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function daily(string $from, string $to): array
    {
        $rows = FeeCollection::query()
            ->with(['collector', 'doctor'])
            ->whereDate('collected_at', '>=', $from)
            ->whereDate('collected_at', '<=', $to)
            ->orderBy('collected_at')
            ->get();

        $paid = $rows->filter(fn (FeeCollection $row): bool => $row->isPaid());

        $days = $paid
            ->groupBy(fn (FeeCollection $row): string => optional($row->collected_at)->toDateString() ?: '')
            ->filter(fn ($items, $day): bool => $day !== '')
            ->map(function ($items, $day) {
                return [
                    'day' => $day,
                    'day_human' => Carbon::parse($day)->toFormattedDateString(),
                    'receipts' => $items->count(),
                    'visiting_total' => round((float) $items->where('fee_type', FeePolicy::VISITING)->sum('paid'), 2),
                    'reporting_total' => round((float) $items->where('fee_type', FeePolicy::REPORTING)->sum('paid'), 2),
                    'discount_total' => round((float) $items->sum('discount'), 2),
                    'cash' => round((float) $items->where('method', FeePolicy::CASH)->sum('paid'), 2),
                    'net' => round((float) $items->sum('paid'), 2),
                ];
            })
            ->sortBy('day')
            ->values()
            ->all();

        return [
            'from' => $from,
            'to' => $to,
            'summary' => [
                'days' => count($days),
                'receipts' => $paid->count(),
                'net' => round((float) $paid->sum('paid'), 2),
                'voided' => $rows->filter(fn (FeeCollection $row): bool => $row->isVoided())->count(),
            ],
            'days' => $days,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function collectors(): array
    {
        return User::query()
            ->whereIn('id', FeeCollection::query()->whereNotNull('collected_by')->distinct()->pluck('collected_by'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(FeeCollection $row): array
    {
        return [
            'id' => $row->id,
            'receipt_no' => $row->receipt_no,
            'patient_name' => $row->patient_name,
            'fee_type_label' => $row->typeLabel(),
            'paid' => (float) $row->paid,
            'method_label' => $row->methodLabel(),
            'status' => $row->status,
            'collected_at' => $row->collected_at?->toDateTimeString(),
            'collected_at_human' => $row->collected_at?->format('d M Y H:i'),
            'collected_by' => $row->collector?->name,
            'doctor' => $row->doctor?->name,
        ];
    }
}
