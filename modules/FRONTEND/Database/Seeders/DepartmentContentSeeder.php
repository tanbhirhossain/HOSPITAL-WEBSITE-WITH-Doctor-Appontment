<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\PageSection;
use Modules\FRONTEND\Models\DepartmentContent;

/**
 * The four bullet lists a department page renders under its intro:
 * Key Services & Procedures, Common Conditions Treated, Associated Health
 * Packages and Departmental FAQs.
 *
 * Everything comes from `Data/departmentContent.php`, transcribed from the
 * live site — there is no `fake()` call here and nothing is invented.
 *
 * Safe to re-run: rows for a department are replaced in full on every run,
 * which is what you want for content that is owned by the seeder.
 */
class DepartmentContentSeeder extends Seeder
{
    public function run(): void
    {
        $content = require __DIR__.'/Data/departmentContent.php';

        foreach (Department::query()->orderBy('sort_order')->get() as $department) {
            $data = $content[$department->slug] ?? null;

            if ($data === null) {
                continue;
            }

            // The tagline and intro live in the data file but the content
            // table only holds bullet lists, so they were previously thrown
            // away. They belong in this department's own hero section:
            // PageContent::sections() does not merge per-department
            // sections with the site-wide ones, so without a department
            // hero row the page falls back to a generic headline.
            if (filled($data['tagline'] ?? null)) {
                PageSection::query()->updateOrCreate(
                    ['department_id' => $department->id, 'section_key' => 'hero'],
                    [
                        'badge' => 'AMZ Medical Department',
                        'title' => $data['tagline'],
                        'subtitle' => $data['description'] ?? null,
                        'is_active' => true,
                    ],
                );
            }

            DepartmentContent::query()
                ->where('department_id', $department->id)
                ->delete();

            $rows = [
                [DepartmentContent::SERVICE, $data['services'] ?? []],
                [DepartmentContent::CONDITION, $data['conditions'] ?? []],
                [DepartmentContent::PACKAGE, $data['packages'] ?? []],
                [DepartmentContent::FAQ, $data['faqs'] ?? []],
            ];

            foreach ($rows as [$type, $items]) {
                foreach (array_values($items) as $index => $item) {
                    // A FAQ entry is a [question, answer] pair; every other
                    // type is just a line of text.
                    [$title, $body] = is_array($item) ? $item : [$item, null];

                    DepartmentContent::query()->create([
                        'department_id' => $department->id,
                        'type' => $type,
                        'title' => $title,
                        'body' => $body,
                        'sort_order' => ($index + 1) * 10,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
