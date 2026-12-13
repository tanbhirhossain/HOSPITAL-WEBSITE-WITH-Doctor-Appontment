<?php

namespace Modules\APPOINTMENT\Repositories;

use Modules\APPOINTMENT\Interfaces\BookingLookupInterface;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Support\PageContent;

/**
 * Reads the clinical reference data the booking screens need.
 *
 * Every read is guarded: the booking form renders before the doctor
 * tables exist in a fresh install, and an unguarded query there would be
 * a 500 rather than an empty dropdown.
 */
class BookingLookupRepository implements BookingLookupInterface
{
    public function doctors(): array
    {
        if (! PageContent::tableReady('doctors')) {
            return [];
        }

        return Doctor::query()
            ->active()
            ->orderedByDepartment()
            ->get(['id', 'name', 'specialty', 'department_id'])
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'specialty' => $doctor->specialty,
                'department_id' => $doctor->department_id,
            ])
            ->all();
    }

    public function departments(): array
    {
        if (! PageContent::tableReady('departments')) {
            return [];
        }

        return Department::query()
            ->active()
            ->ordered()
            ->get(['id', 'title'])
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->title,
            ])
            ->all();
    }

    public function doctorNames(): array
    {
        if (! PageContent::tableReady('doctors')) {
            return [];
        }

        return Doctor::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
