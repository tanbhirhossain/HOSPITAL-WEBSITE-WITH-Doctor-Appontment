<?php

namespace Modules\APPOINTMENT\Interfaces;

use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Models\FeeCollection;

interface FeeCollectionRepositoryInterface
{
    public function paidForAppointment(int $appointmentId): ?FeeCollection;

    public function lockAppointment(int $appointmentId): void;

    /**
     * Receipts taken on one calendar day, newest first.
     *
     * @return Collection<int, FeeCollection>
     */
    public function onDay(?int $doctorId, string $day, ?string $status = null): Collection;

    /**
     * Receipts for one doctor in a date range, oldest first (ledger order).
     *
     * @return Collection<int, FeeCollection>
     */
    public function forDoctorBetween(int $doctorId, string $from, string $to): Collection;
}
