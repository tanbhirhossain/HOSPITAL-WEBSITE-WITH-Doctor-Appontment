<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Services\Concerns\ReadsContent;
use Modules\FRONTEND\Support\DoctorPresenter;
use Modules\FRONTEND\Support\PageContent;

/**
 * Data for "find a doctor" and each doctor's public profile.
 *
 * Filtering happens server side so the result set is shareable by URL and
 * does not depend on the whole directory being shipped to the browser.
 */
class DoctorPageService
{
    use ReadsContent;

    /**
     * @return array<string, mixed>
     */
    public function index(Request $request): array
    {
        $doctors = $this->query(
            Doctor::class,
            fn (Builder $q) => $this->applyFilters(
                $q->with('department')->withCount(['expertises', 'schedules'])->active(),
                $request,
            )->orderedByDepartment(),
        );

        return [
            'sections' => [
                'hero' => PageContent::section('find_doctor'),
                'bottom_cta' => PageContent::section('bottom_cta'),
            ],
            'doctors' => DoctorPresenter::collection($doctors),
            'filters' => $this->appliedFilters($request),
            'filter_options' => $this->filterOptions(),
            'total' => $doctors->count(),
        ];
    }

    /**
     * A doctor profile, or null when the slug does not resolve.
     *
     * @return array<string, mixed>|null
     */
    public function profile(string $slug): ?array
    {
        $doctor = $this->query(
            Doctor::class,
            fn (Builder $q) => $q
                ->with(['department', 'expertises', 'schedules'])
                ->active()
                ->where('slug', $slug),
        )->first();

        if ($doctor === null) {
            return null;
        }

        $colleagues = $this->query(
            Doctor::class,
            fn (Builder $q) => $q
                ->with('department')
                ->active()
                ->where('department_id', $doctor->department_id)
                ->whereKeyNot($doctor->id)
                ->ordered()
                ->limit(3),
        );

        return [
            'doctor' => DoctorPresenter::make($doctor, detailed: true),
            'colleagues' => DoctorPresenter::collection($colleagues),
            'bottom_cta' => PageContent::section('bottom_cta'),
        ];
    }

    /**
     * Rebuild the option lists from the doctors that actually exist, so a
     * filter group never offers an option that returns nothing.
     *
     * @return array<string, mixed>
     */
    public function filterOptions(): array
    {
        $doctors = $this->query(Doctor::class, fn (Builder $q) => $q->with('department')->active());

        return [
            // Department order, not alphabetical: the filter list should
            // match the order departments appear in everywhere else.
            'departments' => $doctors
                ->sortBy(fn (Doctor $d): array => [
                    $d->department?->sort_order ?? PHP_INT_MAX,
                    $d->department?->title ?? '',
                ])
                ->pluck('department.title')
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'specialties' => $doctors
                ->pluck('specialty')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
            // Offered unconditionally: the design calls for the control, and
            // unlike department/specialty it is a fixed taxonomy rather than
            // something derived from the directory. The column is nullable and
            // unseeded, so a choice may legitimately return nothing.
            'genders' => [
                ['value' => 'any', 'label' => 'Any'],
                ['value' => 'female', 'label' => 'Female'],
                ['value' => 'male', 'label' => 'Male'],
            ],
            // Gated on real data. Every seeded consultant has a null
            // experience_years, and `where('experience_years', '<', 10)`
            // silently excludes NULL rows — so without this guard the group
            // looks live but every option returns "No doctors found", which
            // is exactly what "the filter does not work" looks like.
            'experience' => $doctors->contains(fn (Doctor $d): bool => filled($d->experience_years))
                ? [
                    ['value' => 'any', 'label' => 'Any experience'],
                    ['value' => 'under10', 'label' => 'Under 10 years'],
                    ['value' => '10plus', 'label' => '10 years or more'],
                    ['value' => '20plus', 'label' => '20 years or more'],
                ]
                : [],
            'availability' => [
                ['value' => 'available', 'label' => 'Available today'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function appliedFilters(Request $request): array
    {
        return [
            'q' => (string) $request->string('q', ''),
            'department' => self::explodeFilter($request->query('department')),
            'specialty' => self::explodeFilter($request->query('specialty')),
            'experience' => (string) $request->string('experience', 'any'),
            'gender' => (string) $request->string('gender', 'any'),
            'available' => $request->boolean('available'),
        ];
    }

    /**
     * The gender column arrived in a later migration. Until that runs, a
     * `where gender = ...` clause throws - and ReadsContent::query()
     * catches every Throwable and returns an empty collection, which then
     * empties filter_options and hides every filter group on the page. So
     * the filter is skipped rather than allowed to take the page down.
     */
    private function genderColumnReady(): bool
    {
        try {
            return Schema::hasColumn('doctors', 'gender');
        } catch (\Throwable) {
            return false;
        }
    }

    private function applyFilters(Builder $query, Request $request): Builder
    {
        $search = trim((string) $request->string('q', ''));

        return $query
            ->when($search !== '', function (Builder $q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

                $q->where(function (Builder $inner) use ($like): void {
                    $inner
                        ->where('name', 'like', $like)
                        ->orWhere('qualification', 'like', $like)
                        ->orWhere('specialty', 'like', $like)
                        ->orWhere('bio', 'like', $like)
                        ->orWhereHas('department', fn (Builder $d) => $d->where('title', 'like', $like));
                });
            })
            ->when(
                self::explodeFilter($request->query('department')) !== [],
                fn (Builder $q) => $q->whereHas(
                    'department',
                    fn (Builder $d) => $d->whereIn('title', self::explodeFilter($request->query('department'))),
                ),
            )
            ->when(
                self::explodeFilter($request->query('specialty')) !== [],
                fn (Builder $q) => $q->whereIn('specialty', self::explodeFilter($request->query('specialty'))),
            )
            ->when(
                $this->genderColumnReady()
                    && in_array($gender = (string) $request->string('gender', 'any'), ['female', 'male'], true),
                fn (Builder $q) => $q->where('gender', $gender),
            )
            ->when($request->boolean('available'), function (Builder $q): void {
                $today = now()->format('D');

                $q->whereHas(
                    'schedules',
                    fn (Builder $s) => $s
                        ->where('day_of_week', $today)
                        ->where('is_active', true)
                        ->where('availability_status', '!=', 'booked_out'),
                );
            })
            ->when($request->string('experience')->toString() === 'under10', fn (Builder $q) => $q->where('experience_years', '<', 10))
            ->when($request->string('experience')->toString() === '10plus', fn (Builder $q) => $q->where('experience_years', '>=', 10))
            ->when($request->string('experience')->toString() === '20plus', fn (Builder $q) => $q->where('experience_years', '>=', 20));
    }

    /**
     * Departments for the sidebar browse list on the find-a-doctor page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function departments(): array
    {
        return $this->query(
            Department::class,
            fn (Builder $q) => $q->withCount('doctors')->active()->ordered(),
        )
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->title,
                'slug' => $department->slug,
                'doctors_count' => (int) ($department->doctors_count ?? 0),
                'url' => route('departments.single', ['slug' => $department->slug], false),
            ])
            ->values()
            ->all();
    }
    /**
     * Filter values arrive as `?department=Cardiology,Neurology` so a
     * multi-select checkbox group maps onto one readable query string.
     *
     * @return array<int, string>
     */
    private static function explodeFilter(mixed $value): array
    {
        if (is_array($value)) {
            $value = implode(',', $value);
        }

        return collect(explode(',', (string) $value))
            ->map(fn (string $part): string => trim($part))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
