<?php

namespace Modules\APPOINTMENT\Repositories;

use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\AppointmentRepositoryInterface;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\FRONTEND\Support\PageContent;
use Modules\CORE\Support\Repositories\BaseRepository;

class AppointmentRepository extends BaseRepository implements AppointmentRepositoryInterface
{
    /** @var class-string<Appointment> */
    protected string $modelClass = Appointment::class;

    protected array $searchable = ['name', 'phone', 'email'];

    protected array $sortable = ['id', 'name', 'appointment_date', 'slot_start', 'status', 'serial', 'created_at'];

    protected array $filterable = [
        'status' => 'status',
        'doctor_id' => 'doctor_id',
        'department_id' => 'department_id',
        'appointment_date' => 'appointment_date',
    ];

    protected array $dateFilters = ['created_at', 'appointment_date'];

    protected array $with = ['doctor', 'schedule', 'paidFee'];

    /**
     * Guarded because slot generation calls this for every doctor and
     * date, including before the appointments migration has run, where
     * an unguarded query would be a 500 rather than an empty calendar.
     */
    public function holding(int $doctorId, string $date): Collection
    {
        if (! PageContent::tableReady('appointments')) {
            return collect();
        }

        return Appointment::query()
            ->where('doctor_id', $doctorId)
            ->where('appointment_date', $date)
            ->holding()
            ->get(['id', 'slot_start', 'doctor_schedule_id', 'status']);
    }

    public function countForSlot(int $doctorId, string $date, string $start): int
    {
        if (! PageContent::tableReady('appointments')) {
            return 0;
        }

        return Appointment::query()
            ->where('doctor_id', $doctorId)
            ->where('appointment_date', $date)
            ->where('slot_start', $start)
            ->holding()
            ->count();
    }

    public function maxSerial(int $doctorId, string $date): ?int
    {
        if (! PageContent::tableReady('appointments')) {
            return null;
        }

        $max = Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->whereNotNull('serial')
            ->max('serial');

        return $max === null ? null : (int) $max;
    }

    public function serialTaken(int $doctorId, string $date, int $serial, ?int $exceptId = null): bool
    {
        if (! PageContent::tableReady('appointments')) {
            return false;
        }

        return Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->where('serial', $serial)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();
    }

    public function lockDay(int $doctorId, string $date): void
    {
        if (! PageContent::tableReady('appointments')) {
            return;
        }

        Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->lockForUpdate()
            ->get(['id']);
    }

    public function forDoctorBetween(int $doctorId, string $from, string $to): Collection
    {
        if (! PageContent::tableReady('appointments')) {
            return collect();
        }

        return Appointment::query()
            ->with(['doctor.department'])
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', '>=', $from)
            ->whereDate('appointment_date', '<=', $to)
            ->orderBy('appointment_date')
            ->orderByRaw('serial is null')
            ->orderBy('serial')
            ->orderBy('slot_start')
            ->get();
    }
}
