<?php
/** Find a Doctor — AMZ Website Content (template format), Section 4. */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$fields = [
    'title'    => 'Find the Right Doctor for You.',
    'subtitle' => 'Search 70+ consultants by name, department or day. See chamber times and book your serial in a few taps.',
    'updated_at' => now(),
];

// Search placeholder lives in the payload when the page reads one.
$row = DB::table('page_sections')->where('section_key','find_doctor')->whereNull('department_id')->first();
$pl  = json_decode($row->payload ?? 'null', true) ?: [];
$pl['search_placeholder'] = 'Search by doctor name, department or problem';
$pl['empty_message']      = 'No doctor matches these filters. Try fewer filters, or call 10699 and we will help you.';
$pl['help_text']          = 'Need help choosing a doctor? Talk to our Patient Care Team on 10699.';
$fields['payload'] = json_encode($pl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

DB::table('page_sections')->where('section_key','find_doctor')->whereNull('department_id')->update($fields);
Cache::flush();

echo "Find a Doctor content applied.\n";
$r = DB::table('page_sections')->where('section_key','find_doctor')->whereNull('department_id')->first();
echo "  title = {$r->title}\n  sub   = {$r->subtitle}\n  payload = ".$r->payload."\n";
