<?php

namespace Modules\APPOINTMENT\Interfaces;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface DoctorScheduleRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Active schedules for one doctor on one weekday.
     *
     * @return Collection<int, \Modules\DOCTOR\Models\DoctorSchedule>
     */
    public function forDay(int $doctorId, string $weekday): Collection;

    /**
     * The distinct weekdays a doctor publishes a schedule for.
     *
     * Lets a month view skip dates the doctor never works without
     * generating slots for all thirty of them.
     *
     * @return array<int, string>
     */
    public function weekdays(int $doctorId): array;
}
