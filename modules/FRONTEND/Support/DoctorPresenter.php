<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Support\Collection;
use Modules\DOCTOR\Models\Doctor;

/**
 * Maps the DOCTOR module's `doctors` rows onto the shape the public
 * find-a-doctor and profile pages render.
 *
 * The module only ever reads from DOCTOR — it never writes — so the admin
 * panel stays the single source of truth for clinical records.
 */
class DoctorPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function make(Doctor $doctor, bool $detailed = false): array
    {
        $doctor->loadMissing('department');

        $department = $doctor->department;

        $payload = [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'slug' => $doctor->slug,
            'url' => route('doctor-profile', ['slug' => $doctor->slug], false),
            'designation' => $doctor->designation,
            // BMDC registration: how a patient checks the consultant is
            // actually registered. Shown on the profile, null when the
            // consultant has not supplied one.
            'bmdc' => $doctor->bmdc_reg_no ?: null,
            'degree' => $doctor->qualification,
            'gender' => $doctor->gender,
            'specialty' => $doctor->specialty,
            'department' => $department ? [
                'id' => $department->id,
                'name' => $department->title,
                'slug' => $department->slug,
                'url' => route('departments.single', ['slug' => $department->slug], false),
            ] : null,
            'rating' => $doctor->rating !== null ? (float) $doctor->rating : null,
            'reviews' => (int) ($doctor->reviews_count ?? 0),
            // Null, not 0: an unknown experience figure is not "0 years". The
            // cards hide the label when this is null instead of printing
            // "0 yrs exp" under a professor of 30 years.
            'experience' => $doctor->experience_years !== null
                ? (int) $doctor->experience_years
                : null,
            'experience_label' => $doctor->experience,
            'hospital' => $doctor->hospital_name,
            'location' => $doctor->location,
            'image' => $doctor->photo_url,
            'bio' => $doctor->bio,
            'social_links' => $doctor->social_links ?? [],
            'is_featured' => (bool) $doctor->is_featured,
            'available' => self::isAvailable($doctor),
            'tags' => array_values(array_filter([
                $department?->title,
                $doctor->specialty,
            ])),
        ];

        if ($detailed) {
            $payload['expertises'] = self::expertises($doctor);
            $payload['schedules'] = self::schedules($doctor);
        }

        return $payload;
    }

    /**
     * @param  iterable<Doctor>  $doctors
     * @return array<int, array<string, mixed>>
     */
    public static function collection(iterable $doctors): array
    {
        return Collection::make($doctors)
            ->map(fn (Doctor $doctor): array => self::make($doctor))
            ->values()
            ->all();
    }

    /**
     * "Available" means the doctor has an active slot today that is not
     * booked out — used by the find-a-doctor availability filter.
     */
    private static function isAvailable(Doctor $doctor): bool
    {
        if (! $doctor->relationLoaded('schedules')) {
            return true; // listing pages do not load schedules; treat as bookable
        }

        $today = now()->format('D');

        return $doctor->schedules
            ->filter(fn ($schedule): bool => (bool) $schedule->is_active)
            ->filter(fn ($schedule): bool => $schedule->day_of_week === $today)
            ->contains(fn ($schedule): bool => $schedule->availability_status !== 'booked_out');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function expertises(Doctor $doctor): array
    {
        return $doctor->expertises
            ->map(fn ($expertise): array => [
                'title' => $expertise->title,
                'description' => $expertise->description,
                'icon' => $expertise->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function schedules(Doctor $doctor): array
    {
        return $doctor->schedules
            ->filter(fn ($schedule): bool => (bool) $schedule->is_active)
            ->map(fn ($schedule): array => [
                'day' => $schedule->day_of_week,
                'day_label' => self::dayLabel($schedule->day_of_week),
                'start_time' => substr((string) $schedule->start_time, 0, 5),
                'end_time' => substr((string) $schedule->end_time, 0, 5),
                'consultation_type' => $schedule->consultation_type,
                'availability_status' => $schedule->availability_status,
                'max_patients' => (int) $schedule->max_patients,
            ])
            ->values()
            ->all();
    }

    private static function dayLabel(?string $day): string
    {
        $labels = [
            'Sat' => 'Saturday',
            'Sun' => 'Sunday',
            'Mon' => 'Monday',
            'Tue' => 'Tuesday',
            'Wed' => 'Wednesday',
            'Thu' => 'Thursday',
            'Fri' => 'Friday',
        ];

        return $labels[$day] ?? (string) $day;
    }
}
