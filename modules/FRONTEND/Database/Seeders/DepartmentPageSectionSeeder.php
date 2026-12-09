<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\PageSection;

/**
 * Gives every department page its own copy of the blocks the public site
 * renders, instead of leaving them to fall back to the site-wide defaults.
 *
 * `PageSectionSeeder` (DOCTOR module) seeds global rows with a null
 * department; those stay as the fallback. This seeder writes the
 * department-scoped override that `page_section_department_key_unique`
 * allows — one `hero` and one `bottom_cta` per department.
 *
 * The hero subtitle is the tagline that sits under the department name on
 * the live site. Departments whose tagline has not been transcribed yet
 * get a null subtitle and simply fall back, rather than being given
 * invented copy.
 *
 * No image is written: `image` stays null so the field can be filled from
 * the media library uploader instead of a pasted URL.
 *
 * Safe to re-run: keyed on (department_id, section_key).
 */
class DepartmentPageSectionSeeder extends Seeder
{
    public function run(): void
    {
        $content = require __DIR__.'/Data/departmentContent.php';

        foreach (Department::query()->orderBy('sort_order')->get() as $department) {
            $data = $content[$department->slug] ?? [];

            PageSection::query()->updateOrCreate(
                ['department_id' => $department->id, 'section_key' => 'hero'],
                [
                    'badge' => 'AMZ MEDICAL DEPARTMENTS',
                    'title' => $department->title,
                    'subtitle' => $data['tagline'] ?? null,
                    'primary_button_text' => 'Book An Appointment',
                    'primary_button_url' => '/appointment',
                    'secondary_button_text' => 'Find A Doctor',
                    'secondary_button_url' => '/find-doctor',
                    'image' => null,
                    'is_active' => true,
                ],
            );

            PageSection::query()->updateOrCreate(
                ['department_id' => $department->id, 'section_key' => 'bottom_cta'],
                [
                    'badge' => 'BOOK A CONSULTATION',
                    'title' => 'Speak to a '.$department->title.' specialist today.',
                    'subtitle' => 'Choose a time that suits you — in person or online.',
                    'primary_button_text' => 'Book An Appointment',
                    'primary_button_url' => '/appointment',
                    'secondary_button_text' => 'Find A Doctor',
                    'secondary_button_url' => '/find-doctor',
                    'image' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
