<?php

namespace Modules\APPOINTMENT\Repositories;

use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\FeeCollectionRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\FRONTEND\Support\PageContent;

class FeeCollectionRepository implements FeeCollectionRepositoryInterface
{
    public function paidForAppointment(int $appointmentId): ?FeeCollection
    {
        if (! PageContent::tableReady('appointment_fee_collections')) {
            return null;
        }

        return FeeCollection::query()
            ->where('appointment_id', $appointmentId)
            ->paid()
            ->first();
    }

    public function lockAppointment(int $appointmentId): void
    {
        if (! PageContent::tableReady('appointments')) {
            return;
        }

        Appointment::query()->whereKey($appointmentId)->lockForUpdate()->first();
    }

    public function onDay(?int $doctorId, string $day, ?string $status = null): Collection
    {
        if (! PageContent::tableReady('appointment_fee_collections')) {
            return collect();
        }

        return FeeCollection::query()
            ->with(['doctor.department', 'collector'])
            ->when($doctorId, fn ($query) => $query->where('doctor_id', $doctorId))
            ->whereDate('collected_at', $day)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('collected_at')
            ->orderByDesc('id')
            ->get();
    }

    public function forDoctorBetween(int $doctorId, string $from, string $to): Collection
    {
        if (! PageContent::tableReady('appointment_fee_collections')) {
            return collect();
        }

        return FeeCollection::query()
            ->with(['doctor.department', 'collector', 'appointment'])
            ->where('doctor_id', $doctorId)
            ->whereDate('collected_at', '>=', $from)
            ->whereDate('collected_at', '<=', $to)
            ->orderBy('collected_at')
            ->orderBy('id')
            ->get();
    }
}
