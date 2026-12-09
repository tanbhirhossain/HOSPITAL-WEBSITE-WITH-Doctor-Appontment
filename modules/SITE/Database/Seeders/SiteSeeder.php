<?php

namespace Modules\SITE\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\SITE\Models\SocialLink;
use Modules\SITE\Services\SettingService;

/**
 * Seeds the site chrome that used to be hard-coded in Footer.vue.
 *
 * Social URLs are deliberately left empty: the old markup had
 * href="#" for all five, and inventing real addresses for a hospital's
 * accounts would put wrong information on a public page. An empty URL
 * fails validation, so the rows are created with the platform's own
 * profile root left blank and must be filled in by an editor before the
 * icons go live.
 */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
    }

    private function seedSettings(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('site_settings')) {
            return;
        }

        // Only the hotline and email are seeded: they are the two values
        // Footer.vue hard-coded, so carrying them across keeps the site
        // looking exactly as it does today. The rest are left blank for
        // the hospital to fill in.
        $defaults = [
            'hotline' => '10699',
            'email' => 'care@amzhospital.com',
        ];

        foreach (SettingService::FIELDS as $key => $meta) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $defaults[$key] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }
    }
}
