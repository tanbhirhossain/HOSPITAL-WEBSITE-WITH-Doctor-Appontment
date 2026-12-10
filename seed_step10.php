<?php
/**
 * Step 10 - the two user-specified links/pages.
 *
 *  1. Report Download (home quick tile) points at the ERP report portal:
 *     http://erp.amzhospitalbd.com/online-report/find
 *  2. Home Sample Collection (home quick tile) gets a real page at
 *     /blood/home-collections, modelled on the live AMZ reference page.
 *
 * Also drops the footer "Journal" link, which the doc says to remove.
 * The new page copy lives in page_sections under `home_collection.*`.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$now = now();

/* ------------------------------------------------------- quick tile links */
DB::table("quick_actions")->where("id", 2)->update([
    "url" => "http://erp.amzhospitalbd.com/online-report/find",
    "updated_at" => $now,
]);
DB::table("quick_actions")->where("id", 1)->update([
    "url" => "/blood/home-collections",
    "updated_at" => $now,
]);
foreach (DB::table("quick_actions")->orderBy("sort_order")->get() as $q) {
    echo "  tile: ".str_replace('|',' ',$q->label)." -> {$q->url}\n";
}

/* ---------------------------------------------------- home collection copy */
$SECTIONS = [
    "home_collection.hero" => [
        "badge"    => "SAMPLE AT HOME",
        "title"    => "Home Sample Collections",
        "subtitle" => "Schedule your appointment and our trained phlebotomist will come to your home, collect your blood or urine sample safely, and bring it to the AMZ laboratory.",
    ],
    "home_collection.how" => [
        "badge"    => "HOW IT WORKS",
        "title"    => "How It Works",
        "subtitle" => "Three steps from booking to report.",
        "payload"  => ["items" => [
            ["number"=>"1","title"=>"Book Online","body"=>"Fill out this form with your details and preferred time."],
            ["number"=>"2","title"=>"We Visit You","body"=>"A certified phlebotomist will arrive at your location for hygienic sample collection."],
            ["number"=>"3","title"=>"Get Reports Online","body"=>"Access your reports securely through our online portal within 24-48 hours."],
        ]],
    ],
    "home_collection.why" => [
        "badge"    => "WHY CHOOSE US",
        "title"    => "Why Choose Us?",
        "payload"  => ["items" => [
            ["icon"=>"shield","title"=>"Certified & Trained Staff"],
            ["icon"=>"scan","title"=>"Fast & Accurate Results"],
            ["icon"=>"clipboard-check","title"=>"Strict Hygiene Protocols"],
            ["icon"=>"hand-heart","title"=>"Affordable & Transparent Pricing"],
        ]],
    ],
    "home_collection.notes" => [
        "badge"    => "BEFORE YOU BOOK",
        "title"    => "What to Know",
        "payload"  => ["items" => [
            ["title"=>"Is it safe?","body"=>"Yes. Staff use new, single-use needles and sealed tubes for every patient."],
            ["title"=>"Can I give a fasting sample at home?","body"=>"Yes. Book an early-morning slot and stay fasting until the visit."],
            ["title"=>"How much does it cost?","body"=>"A home collection fee applies in addition to the test cost. Call 10699 to confirm the current fee for your area."],
            ["title"=>"Which areas are covered?","body"=>"Badda, Rampura, Banasree, Aftabnagar, Gulshan, Baridhara, Bashundhara, Notun Bazar and nearby areas. Call 10699 to check your address."],
        ]],
    ],
];

$written = 0;
foreach ($SECTIONS as $key => $row) {
    if (DB::table("page_sections")->where("section_key", $key)->exists()) {
        $data = ["updated_at" => $now];
        foreach (["badge","title","subtitle"] as $col) $data[$col] = $row[$col] ?? null;
        if (isset($row["payload"])) $data["payload"] = json_encode($row["payload"], JSON_UNESCAPED_UNICODE);
        DB::table("page_sections")->where("section_key",$key)->update($data);
    } else {
        DB::table("page_sections")->insert([
            "section_key" => $key,
            "badge"       => $row["badge"] ?? null,
            "title"       => $row["title"] ?? null,
            "subtitle"    => $row["subtitle"] ?? null,
            "payload"     => isset($row["payload"]) ? json_encode($row["payload"], JSON_UNESCAPED_UNICODE) : null,
            "is_active"   => 1,
            "created_at"  => $now,
            "updated_at"  => $now,
        ]);
    }
    $written++;
}
echo "\nsections written: $written\n";

Cache::flush();
