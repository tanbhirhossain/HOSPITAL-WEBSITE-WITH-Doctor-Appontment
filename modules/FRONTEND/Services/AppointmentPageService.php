<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Schema;



use Modules\APPOINTMENT\Models\Appointment;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Services\Concerns\ReadsContent;
use Modules\FRONTEND\Support\DepartmentPresenter;
use Modules\FRONTEND\Support\DoctorPresenter;

/**
 * Data for the multi-step booking journey.
 *
 * Departments and doctors come straight from the DOCTOR module. Time
 * Slots are no longer built here: APPOINTMENT's SlotService derives
 * them from each doctor's published schedule for that weekday, so the
 * calendar offers only times the hospital has actually published.
 */
class AppointmentPageService
{
    use ReadsContent;

    /** Minutes between generated slots. */
    private const SLOT_MINUTES = 30;

    /** @return array<int, array<string, mixed>> */
    public function departments(): array
    {
        return DepartmentPresenter::collection(
            $this->query(
                Department::class,
                fn ($q) => $q->with('category')->withCount('doctors')->active()->ordered(),
            ),
        );
    }

    /**
     * Doctors in a department, ready to pick from.
     *
     * @return array<int, array<string, mixed>>
     */
    public function doctors(?int $departmentId = null, ?string $gender = null): array
    {
        return DoctorPresenter::collection(
            $this->query(
                Doctor::class,
                fn ($q) => $q
                    ->with('department')
                    ->when($departmentId, fn ($qq) => $qq->where('department_id', $departmentId))
                    // Guarded like the Find Doctor filter: the column
                    // arrived in a later migration, and querying it before
                    // that runs would empty the whole list.
                    ->when(
                        $gender && $gender !== 'any' && self::genderColumnReady(),
                        fn ($qq) => $qq->where('gender', $gender),
                    )
                    ->active()
                    ->orderBy('name'),
            ),
        );
    }

    public static function genderColumnReady(): bool
    {
        try {
            return Schema::hasColumn('doctors', 'gender');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * A readable reference for the confirmation screen.
     */
    public function reference(int $appointmentId): string
    {
        return sprintf('AMZ-%s-%05d', now()->format('Y'), $appointmentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Appointment
    {
        return Appointment::query()->create($data);
    }
}
