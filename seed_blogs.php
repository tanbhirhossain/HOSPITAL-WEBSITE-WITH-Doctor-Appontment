<?php
/**
 * Step 9a - Blogs hub (content doc 7.4).
 *
 * The five guide cards already exist and keep their routes; only their
 * card lines are replaced with the doc's wording. The hero, Watch & Learn,
 * trust strip and News & Media blocks get the doc's headings and lines.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$now = now();

/* ---------------------------------------------------------- guide cards */
$guideLines = [
    "Symptoms Guide"        => "Common warning signs and when to see a doctor.",
    "Treatment Guide"       => "Tests, procedures and recovery, explained simply.",
    "Health Checkup Guide"  => "Which check-ups you may need, and when.",
    "Patient Guide"         => "Appointments, admission, visiting and discharge.",
    "Emergency Guide"       => "What to do in an emergency, and when to call 10699.",
];
$g = 0;
foreach ($guideLines as $title => $line) {
    $n = DB::table("articles")->where("kind","blog")->where("slug", \Illuminate\Support\Str::slug($title))
        ->update(["excerpt"=>$line, "updated_at"=>$now]);
    if (! $n) {
        // slug may be spelled slightly differently; fall back to title match
        $n = DB::table("articles")->where("title",$title)->update(["excerpt"=>$line, "updated_at"=>$now]);
    }
    $g += $n;
    echo "  guide: $title -> $n\n";
}

/* --------------------------------------------------- page section copy */
$sections = [
    "blogs.hero" => [
        "badge"    => "HEALTH RESOURCES",
        "title"    => "Health Guides You Can Trust",
        "subtitle" => "Simple, practical guides from AMZ doctors to help you and your family make informed health decisions.",
    ],
    "blogs.categories" => [
        "badge"    => "GUIDE CATEGORIES",
        "title"    => "Find the Guide You Need",
        "subtitle" => "Five kinds of guide, one plain purpose: helping you decide what to do next.",
    ],
    "blogs.videos" => [
        "badge"    => "VIDEO BLOGS",
        "title"    => "Watch & Learn",
        "subtitle" => "Short videos from AMZ doctors on common problems, treatments and hospital services.",
    ],
    "blogs.trust" => [
        "badge"    => "OUR EDITORIAL STANDARD",
        "title"    => "Your Health. Reliable Information.",
        "subtitle" => "Every article is reviewed by an AMZ doctor before it is published.",
        "payload"  => ["items"=>[
            ["icon"=>"clipboard-check","title"=>"Doctor Reviewed"],
            ["icon"=>"stethoscope","title"=>"Written by AMZ Specialists"],
            ["icon"=>"sparkles","title"=>"Easy to Understand"],
        ]],
    ],
    "blogs.news" => [
        "badge"    => "AMZ HOSPITAL UPDATES",
        "title"    => "News & Media",
        "subtitle" => "Announcements, service updates and events from AMZ Hospital.",
    ],
];
$done = 0; $missing = [];
foreach ($sections as $key => $row) {
    if (! DB::table("page_sections")->where("section_key",$key)->exists()) { $missing[] = $key; continue; }
    $data = ["updated_at"=>$now];
    foreach (["badge","title","subtitle"] as $col) $data[$col] = $row[$col];
    if (isset($row["payload"])) $data["payload"] = json_encode($row["payload"], JSON_UNESCAPED_UNICODE);
    DB::table("page_sections")->where("section_key",$key)->update($data);
    $done++;
}
echo "\nsections written: $done | missing: ".implode(', ', $missing)."\n";
echo "guide cards updated: $g\n";
Cache::flush();
