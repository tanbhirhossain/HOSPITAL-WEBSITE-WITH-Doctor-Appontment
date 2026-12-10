<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

// 1. FAQ heading: the doc calls it "Questions About This Center?"
DB::table('page_sections')->where('section_key','centres_single.faq')->update([
  'badge' => 'HELPFUL ANSWERS',
  'title' => 'Questions About This Center?',
  'updated_at' => now(),
]);

// 2. The related-centres strip shared the conditions H2 verbatim. The doc
//    names the conditions block "Looking for Specialized Care?" and gives no
//    title for this strip, so it gets its own label instead of a duplicate.
DB::table('page_sections')->where('section_key','centres_single.related')->update([
  'badge' => 'KEEP EXPLORING',
  'title' => 'Other Centers of Excellence',
  'subtitle' => 'Every Center brings its own specialists and services together around one need.',
  'updated_at' => now(),
]);

Cache::flush();
foreach (['centres_single.faq','centres_single.related','centres_single.needs'] as $k) {
  $r = DB::table('page_sections')->where('section_key',$k)->first();
  echo "$k -> badge=".($r->badge ?? '-')." title=".($r->title ?? '-')."\n";
}
