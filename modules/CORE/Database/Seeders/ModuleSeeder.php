<?php

namespace Modules\CORE\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Database\Seeders\DepartmentCategorySeeder;
use Modules\DOCTOR\Database\Seeders\DepartmentSeeder;
use Modules\DOCTOR\Database\Seeders\DoctorScheduleSeeder;
use Modules\DOCTOR\Database\Seeders\DoctorSeeder;
use Modules\DOCTOR\Database\Seeders\PageSectionSeeder;
use Modules\DOCTOR\Database\Seeders\SymptomSeeder;
use Modules\FRONTEND\Database\Seeders\ArticleSeeder;
use Modules\FRONTEND\Database\Seeders\CareTeamSeeder;
use Modules\FRONTEND\Database\Seeders\CriticalCareContentSeeder;
use Modules\FRONTEND\Database\Seeders\DepartmentContentSeeder;
use Modules\FRONTEND\Database\Seeders\DepartmentPageSectionSeeder;
use Modules\FRONTEND\Database\Seeders\FooterPageCopySeeder;
use Modules\FRONTEND\Database\Seeders\PageContentSeeder;
use Modules\SITE\Database\Seeders\SiteSeeder;

/**
 * Single entry point for every module seeder.
 *
 * `database/seeders/DatabaseSeeder.php` is left exactly as the framework
 * ships it, so seeding is started explicitly:
 *
 *      php artisan db:seed --class="Modules\CORE\Database\Seeders\ModuleSeeder"
 *
 * ---------------------------------------------------------------------------
 * What runs, and what does not
 * ---------------------------------------------------------------------------
 * Two kinds of record live in the DOCTOR module, and they are treated
 * differently:
 *
 * RUNS — content transcribed from amzhospitalbd.com. None of these
 *   classes call `fake()`:
 *   DepartmentCategorySeeder, DepartmentSeeder, SymptomSeeder,
 *   DoctorSeeder, DepartmentPageSectionSeeder, DepartmentContentSeeder.
 *   Departments, their categories, the "what brings you here" symptom
 *   tiles and the consultants listed on /doctors are all content the live
 *   site publishes, so seeding them reproduces the real hospital rather
 *   than a demo of one.
 *
 * RUNS, BUT IS PLACEHOLDER — DoctorScheduleSeeder.
 *   The live site publishes no consulting rota, so the weekly slots are
 *   invented. They are seeded anyway because the profile's schedule list
 *   and the four-step booking form are empty without them: "Choose Date"
 *   is built from the days a doctor actually consults. The data is
 *   deterministic (no fake(), no randomness) and is documented as
 *   placeholder in the seeder itself. Replace it with real rotas before
 *   this goes near a patient.
 *
 * DOES NOT RUN — DoctorExpertiseSeeder.
 *   Fabricated per-doctor focus areas with nothing real to transcribe; the
 *   live site publishes no such list. Kept as reference material for the
 *   admin UI that writes the table:
 *
 *      php artisan db:seed --class="Modules\DOCTOR\Database\Seeders\DoctorExpertiseSeeder"
 *
 *   DoctorScheduleSeeder is already registered below, so it needs no
 *   separate command.
 *
 * Order matters: access control first (so audited writes have a user), then
 * the department hierarchy, then the consultants inside it, then page
 * sections, then the FRONTEND module's content lists.
 */
class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,

            // Clinical taxonomy behind the department pages.
            DepartmentCategorySeeder::class,
            DepartmentSeeder::class,
            SymptomSeeder::class,

            // Real consultants, transcribed from /doctors. Must follow
            // DepartmentSeeder: each doctor is matched to a department by slug.
            DoctorSeeder::class,

            // Placeholder weekly rotas. Must follow DoctorSeeder. Needed for
            // the profile schedule and the booking form - see the note above.
            DoctorScheduleSeeder::class,

            // Editable headings / buttons for the public site.
            PageSectionSeeder::class,

            // Per-department overrides of the blocks above, plus the
            // services / conditions / packages / FAQ lists.
            DepartmentPageSectionSeeder::class,
            DepartmentContentSeeder::class,

            // Homepage lists: hero slides, quick actions, centres, packages,
            // news, blogs, partners, testimonials, stats, one-off settings.
            PageContentSeeder::class,

            // §8 footer-linked pages: Services hub, Contact, Bed & Cabin
            // Charges and the nine service pages.
            FooterPageCopySeeder::class,

            // News and blog posts. Runs after PageContentSeeder, which no
            // longer writes articles of its own.
            ArticleSeeder::class,
            CriticalCareContentSeeder::class,
            \Modules\FRONTEND\Database\Seeders\CriticalCarePageSeeder::class,
            CareTeamSeeder::class,
            \Modules\FRONTEND\Database\Seeders\PageCopySeeder::class,
            \Modules\FRONTEND\Database\Seeders\CentrePageSeeder::class,

            // Site chrome now owned by the SITE module. Runs last so the
            // settings rows exist before anything reads them.
            SiteSeeder::class,

            SeoMetaDataSeeder::class,
        ]);
    }
}
