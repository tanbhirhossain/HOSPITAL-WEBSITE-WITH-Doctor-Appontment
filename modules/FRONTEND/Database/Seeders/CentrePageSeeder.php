<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\CentreContent;
use Modules\FRONTEND\Support\CentrePageDefaults;
use Modules\FRONTEND\Support\PageContent;

/**
 * Give every published centre its own page blocks (copied from the current
 * visual) so editors can change one centre without touching the others.
 *
 * Safe to re-run: only fills empty payload / missing content rows.
 */
class CentrePageSeeder extends Seeder
{
    public function run(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('centre_contents')) {
            return;
        }

        foreach (Centre::query()->orderBy('id')->get() as $centre) {
            if (! is_array($centre->payload) || $centre->payload === []) {
                $centre->payload = CentrePageDefaults::payload();
                $centre->save();
            }

            if ($centre->contents()->ofType(CentreContent::IDENTITY)->doesntExist()) {
                foreach (CentrePageDefaults::identityItems() as $item) {
                    $centre->contents()->create($item + ['is_active' => true]);
                }
            }

            if ($centre->contents()->ofType(CentreContent::FAQ)->doesntExist()) {
                foreach (CentrePageDefaults::faqs((string) $centre->title) as $item) {
                    $centre->contents()->create($item + ['is_active' => true]);
                }
            }
        }

        PageContent::forget();
    }
}
