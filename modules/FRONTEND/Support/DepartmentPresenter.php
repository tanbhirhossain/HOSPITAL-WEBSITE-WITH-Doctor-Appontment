<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Support\Collection;
use Modules\DOCTOR\Models\Department;

/** Shapes a DOCTOR module department for the public department pages. */
class DepartmentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function make(Department $department, bool $detailed = false): array
    {
        $category = $department->category;

        $payload = [
            'id' => $department->id,
            'name' => Localized::pick($department->title, $department->translations, 'title') ?: $department->title,
            'slug' => $department->slug,
            'url' => route('departments.single', ['slug' => $department->slug], false),
            'description' => Localized::pick($department->short_description, $department->translations, 'short_description'),
            'icon' => $department->icon ?? self::fallbackIcon($department->title),
            'image' => $department->featured_image,
            'category' => $category ? [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ] : null,
            'doctors_count' => (int) ($department->doctors_count ?? 0),
            'is_featured' => (bool) $department->is_featured,
            'is_popular' => (bool) $department->is_popular_search,
        ];

        if ($detailed) {
            $payload['sections'] = PageContent::sections($department->id);
            $payload['symptoms'] = $department->symptoms
                ->map(fn ($symptom): array => [
                    'id' => $symptom->id,
                    'title' => $symptom->title,
                    'icon' => $symptom->icon ?? 'stethoscope',
                    'url' => $symptom->link_url,
                ])
                ->values()
                ->all();
        }

        return $payload;
    }

    /**
     * @param  iterable<Department>  $departments
     * @return array<int, array<string, mixed>>
     */
    public static function collection(iterable $departments, bool $detailed = false): array
    {
        return Collection::make($departments)
            ->map(fn (Department $department): array => self::make($department, $detailed))
            ->values()
            ->all();
    }

    /**
     * The legacy static markup shipped with an icon per department. When a
     * department has no icon configured we keep a neutral one rather than
     * rendering a broken <img>.
     */
    private static function fallbackIcon(?string $title): string
    {
        $map = [
            'cardiology' => '/assets/icons/department-cardiology.svg',
            'medicine' => '/assets/icons/department-medicine.svg',
            'surgery' => '/assets/icons/department-surgery.svg',
            'ent' => '/assets/icons/department-ent.svg',
            'plastic' => '/assets/icons/department-plastic.svg',
            'gynaecology' => '/assets/icons/department-gynaecology.svg',
        ];

        $slug = str((string) $title)->slug()->value();

        foreach ($map as $needle => $icon) {
            if (str_contains($slug, $needle)) {
                return $icon;
            }
        }

        return '/assets/icons/department-medicine.svg';
    }
}
