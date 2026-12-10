<?php
/**
 * Step 7 - Health Packages (content doc 7.1 / 7.2).
 *
 * The live rows were the four template samples: "Basic Checkup",
 * "Women Checkup" (twice) and "Family Checkup", all sharing one test list
 * and one price. They are replaced with the approved package list, in the
 * doc's groups and order.
 *
 * The table has no group / tests / doctor-review columns, so the group and
 * the "who it is for" line travel in `summary`, which is what the card body
 * renders. No price is invented: the doc marks every price [CONFIRM], so
 * fields stay empty and the standard price note is shown instead.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$now = now();

$PACKAGES = [
    // Executive check-up
    ["Executive Basic (Male)",        "Executive check-up · For men who want a yearly basic screening.",        "stethoscope"],
    ["Executive Premier (Male, above 35)", "Executive check-up · For men above 35 who want a fuller yearly screening.", "activity"],
    ["Executive Basic (Female)",      "Executive check-up · For women who want a yearly basic screening.",       "heart"],
    ["Executive Premier (Female, above 35)", "Executive check-up · For women above 35 who want a fuller yearly screening.", "heart-pulse"],
    // Whole body check-up
    ["Whole Body Check-up (Male, above 45)",   "Whole body check-up · For men above 45 who want a complete check-up.", "scan"],
    ["Whole Body Check-up (Female, below 35)", "Whole body check-up · For women below 35 who want a complete check-up.", "scan"],
    // Screening
    ["Diabetes Check-up",  "Screening · For anyone monitoring blood sugar or living with diabetes.", "pill"],
    ["Cardiac Screening 01", "Screening · A first heart screening for risk factors and symptoms.", "heart"],
    ["Cardiac Screening 02", "Screening · A fuller heart screening for ongoing risk and follow-up.", "heart-pulse"],
    ["Liver Screening",    "Screening · Checks the liver when there are symptoms or risk factors.", "activity"],
    ["Dengue Screening",   "Screening · For fever with body ache, rash or low platelets.", "shield"],
    ["Child Check-up",     "Screening · A general check-up for children.", "baby"],
    // Travel & Hajj
    ["Traveler Package 1",  "Travel & Hajj · A short pre-travel health check.", "clipboard-check"],
    ["Traveler Package 2",  "Travel & Hajj · A fuller pre-travel health check.", "clipboard-check"],
    ["Hajj Pre-Health Check-up", "Travel & Hajj · The check-up needed before Hajj.", "hospital"],
    // Corporate
    ["Corporate Package (on request)", "Corporate · Staff check-ups for factories, offices and interns. Booked on request.", "users"],
    // Others
    ["Drug Test (Dope Test)",        "Other check-ups · A laboratory drug screening test.", "file-check"],
    ["Ramadan Health Check-up",      "Other check-ups · A seasonal check-up for people who fast.", "clock"],
];

$stats = ["packages"=>0, "retired"=>0, "removed"=>0];

// Retire the template samples. Two of the four were duplicates of each other.
$stats["retired"] = DB::table("health_packages")->where("is_active", 1)
    ->update(["is_active"=>0, "updated_at"=>$now]);

$sort = 10;
foreach ($PACKAGES as $i => $row) {
    list($title, $summary, $icon) = $row;
    $data = [
        "title"        => $title,
        "summary"      => $summary,
        "icon"         => $icon,
        // One price, as the doc asks. Prices are [CONFIRM] in the doc, so the
        // columns stay empty rather than repeating the template's BDT 2,000.
        "weekly_price" => null,
        "monthly_price"=> null,
        "yearly_price" => null,
        "is_featured"  => $i < 4 ? 1 : 0,
        "sort_order"   => $sort,
        "is_active"    => 1,
        "updated_at"   => $now,
    ];
    $id = DB::table("health_packages")->insertGetId($data + ["created_at"=>$now]);
    DB::table("health_packages")->where("id",$id)
        ->update(["link_url" => "/health-packages/".$id]);
    $sort += 10;
    $stats["packages"]++;
}

echo "Health packages written:\n";
foreach ($stats as $k=>$v) echo "  $k = $v\n";
echo "\nactive: ".DB::table("health_packages")->where("is_active",1)->count()."\n";

Cache::flush();
