<?php

namespace Modules\APPOINTMENT\Repositories;

use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\DoctorScheduleRepositoryInterface;
use Modules\FRONTEND\Support\PageContent;
use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\DOCTOR\Models\DoctorSchedule;

class DoctorScheduleRepository extends BaseRepository implements DoctorScheduleRepositoryInterface
{
    /** @var class-string<DoctorSchedule> */
    protected string $modelClass = DoctorSchedule::class;

    protected array $searchable = ['day_of_week'];

    protected array $sortable = ['id', 'day_of_week', 'start_time', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
        'doctor_id' => 'doctor_id',
    ];

    protected array $with = ['doctor'];

    /**
     * Queried on every date change in the booking form, so it returns an
     * empty set when the table is absent rather than throwing a 500
     * before the appointments migration has run.
     */
    public function forDay(int $doctorId, string $weekday): Collection
    {
        if (! PageContent::tableReady('doctor_schedules')) {
            return collect();
        }

        return DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $weekday)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();
    }

    public function weekdays(int $doctorId): array
    {
        if (! PageContent::tableReady('doctor_schedules')) {
            return [];
        }

        return DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->distinct()
            ->pluck('day_of_week')
            ->filter(fn (mixed $day): bool => is_string($day) && $day !== '')
            ->values()
            ->all();
    }
}
