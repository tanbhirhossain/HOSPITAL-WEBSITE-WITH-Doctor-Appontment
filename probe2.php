<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$row = DB::table('page_sections')->where('section_key','hero')->where('department_id',1)->first();
print_r($row);
$sects = \Modules\FRONTEND\Support\PageContent::sections(1);
echo "\n=== sections(1) ===\n";
print_r(array_keys($sects));
print_r($sects['hero']);
