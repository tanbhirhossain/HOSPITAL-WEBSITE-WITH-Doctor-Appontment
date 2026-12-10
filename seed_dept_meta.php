<?php
/**
 * Step 4a — Departments hub + department metadata.
 * AMZ Website Content (template format) §5.1, §5.2 notes.
 *
 * Titles/slugs/categories and the "What brings you here?" tiles only.
 * No layout is changed.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\DOCTOR\Models\PageSection;

// ── §5.1 note: rename "Dental & ENT" tab → "Skin & ENT" (AMZ has no dental dept)
DB::table('department_categories')->where('slug','dental-ent')->update([
    'name' => 'Skin & ENT', 'updated_at' => now(),
]);
// "Diagnostics" is not a medical department tab in the approved template.
DB::table('department_categories')->where('slug','diagnostics')->update([
    'name' => 'Cancer', 'slug' => 'cancer', 'updated_at' => now(),
]);

// ── §5.1 note: department renames (exact wording from the document)
$renames = [
    'Psychiatrist'                        => 'Psychiatry',
    'Pediatric Surgeon'                   => 'Pediatric Surgery',
    'Vascular Surgeon'                    => 'Vascular Surgery',
    'Diabetics, Hormone & Nutrition'      => 'Diabetes, Hormone & Nutrition',
    'Respiratory And Medicine'            => 'Respiratory Medicine',
    'Haematology'                         => 'Hematology',
    'Orthopedic'                          => 'Orthopedics',
    'Pediatric'                           => 'Pediatrics',
];
foreach ($renames as $from => $to) {
    $row = DB::table('departments')->where('title', $from)->first();
    if ($row) {
        DB::table('departments')->where('id', $row->id)->update([
            'title' => $to,
            'slug'  => Str::slug($to),
            'updated_at' => now(),
        ]);
        echo "  renamed: $from -> $to\n";
    }
}

// ── §5.1 note: merge "Liver & Gastroenterology" into "Hepatology & Gastroenterology"
$liver = DB::table('departments')->where('slug','liver-gastroenterology')->first();
$hep   = DB::table('departments')->where('slug','hepatology-gastroenterology')->first();
if ($liver && $hep) {
    // move anything pointing at the duplicate, then retire it
    DB::table('doctors')->where('department_id',$liver->id)->update(['department_id'=>$hep->id,'updated_at'=>now()]);
    DB::table('page_sections')->where('department_id',$liver->id)->delete();
    DB::table('department_contents')->where('department_id',$liver->id)->delete();
    DB::table('departments')->where('id',$liver->id)->update(['is_active'=>0,'updated_at'=>now()]);
    echo "  merged: Liver & Gastroenterology -> Hepatology & Gastroenterology (dept {$liver->id} retired)\n";
}

// ── Category assignment so the filter tabs work (Medicine/Surgery/Mother&Child/Cancer/Skin&ENT)
$catId = fn(string $slug) => DB::table('department_categories')->where('slug',$slug)->value('id');
$map = [
    'Medicine'                              => 'medicine',
    'Cardiology'                            => 'medicine',
    'Respiratory Medicine'                  => 'medicine',
    'Diabetes, Hormone & Nutrition'         => 'medicine',
    'Hepatology & Gastroenterology'         => 'medicine',
    'Nephrology'                            => 'medicine',
    'Neuro Medicine'                        => 'medicine',
    'Psychiatry'                            => 'medicine',
    'Hematology'                            => 'medicine',
    'Oncology'                              => 'cancer',
    'Surgical Oncology'                     => 'cancer',
    'Pediatric Hematology and Oncology'     => 'cancer',
    'General, Laparoscopic & Laser Surgery' => 'surgery',
    'Colorectal Surgery'                    => 'surgery',
    'Hepatobiliary & Pancreatic Surgery'    => 'surgery',
    'Thoracic Surgery'                      => 'surgery',
    'Vascular Surgery'                      => 'surgery',
    'Urology'                               => 'surgery',
    'Neurosurgery'                          => 'surgery',
    'Orthopedics'                           => 'surgery',
    'Interventional Pain Medicine'          => 'surgery',
    'Plastic, Aesthetic & Laser Surgery'    => 'surgery',
    'Gynecology & Obstetrics'               => 'mother-child',
    'Pediatrics'                            => 'mother-child',
    'Pediatric Surgery'                     => 'mother-child',
    'Physical Medicine & Rehabilitation'    => 'mother-child',
    'Dermatology & Venereology'             => 'dental-ent',
    'ENT'                                   => 'dental-ent',
];
foreach ($map as $title => $slug) {
    $id = $catId($slug);
    if ($id) {
        DB::table('departments')->where('title',$title)->update([
            'department_category_id' => $id, 'updated_at' => now(),
        ]);
    }
}

// ── §5.1 "What Brings You Here?" tiles — replace "Teeth & Gum" with "Skin & Hair"
$tiles = [
    ['Heart & Chest',    'Cardiology · Respiratory Medicine · Thoracic Surgery',                    '/departments/cardiology'],
    ['Brain & Nerve',    'Neuro Medicine · Neurosurgery',                                          '/departments/neuro-medicine'],
    ['Bones & Joints',   'Orthopedics · Physical Medicine & Rehabilitation · Pain Medicine',        '/departments/orthopedics'],
    ['Stomach & Gut',    'Hepatology & Gastroenterology · General Surgery · Colorectal Surgery',    '/departments/hepatology-gastroenterology'],
    ['Breathing',        'Respiratory Medicine · ENT',                                             '/departments/respiratory-medicine'],
    ['Pregnancy & Baby', 'Gynecology & Obstetrics · Pediatrics',                                    '/departments/gynecology-obstetrics'],
    ['Child Health',     'Pediatrics · Pediatric Surgery · Pediatric Hematology & Oncology',        '/departments/pediatrics'],
    ['Skin & Hair',      'Dermatology & Venereology · Plastic, Aesthetic & Laser Surgery',          '/departments/dermatology-venereology'],
];
DB::table('symptoms')->delete();
foreach ($tiles as $i => [$title, $desc, $url]) {
    DB::table('symptoms')->insert([
        'title' => $title, 'icon' => null, 'link_url' => $url,
        'sort_order' => ($i + 1) * 10, 'is_active' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}
echo "  symptoms replaced (" . count($tiles) . " tiles)\n";

// ── §5.1 hub-page section copy
$hub = [
    'departments_hero' => [
        'badge' => 'AMZ MEDICAL DEPARTMENTS',
        'title' => 'Find the Right Department for Your Care.',
        'subtitle' => '28 specialist departments under one roof. Start with your problem, or search by department or doctor.',
    ],
    'what_brings_you_here' => [
        'title' => 'What Brings You Here?',
        'subtitle' => 'Start with your problem. We will show you the right department.',
    ],
    'department_search' => [
        'badge' => 'START YOUR SEARCH',
        'title' => 'Or Search by Specialty',
        'subtitle' => 'Search by department, specialty or doctor name.',
    ],
    'all_departments' => [
        'badge' => 'EXPLORE CARE',
        'title' => 'All Departments',
        'subtitle' => 'Find the care that fits your needs.',
    ],
    'urgent_care' => [
        'title' => 'Emergency care that starts the moment you arrive.',
        'subtitle' => 'A 24/7 emergency department with imaging, laboratory and critical care support in the same building.',
    ],
];
foreach ($hub as $key => $fields) {
    $fields['updated_at'] = now();
    DB::table('page_sections')->where('section_key',$key)->whereNull('department_id')->update($fields);
}
// Closing banner for the hub rides on the global bottom_cta
DB::table('page_sections')->where('section_key','bottom_cta')->whereNull('department_id')->update([
    'title' => 'Your Care Starts With the Right Specialist.',
    'subtitle' => 'Find the department and doctor that best match your needs.',
    'primary_button_text' => 'Find a Doctor',
    'primary_button_url' => '/find-doctor',
    'secondary_button_text' => 'Book Appointment',
    'secondary_button_url' => '/appointments/book',
    'updated_at' => now(),
]);
echo "  hub section copy applied\n";

Cache::flush();
echo "\nDepartments now:\n";
foreach (DB::table('departments')->where('is_active',1)->orderBy('id')->get() as $d) {
    $cat = DB::table('department_categories')->where('id',$d->department_category_id)->value('name');
    echo "  {$d->id}. {$d->title}  [{$cat}]\n";
}
echo "  active = ".DB::table('departments')->where('is_active',1)->count()."\n";
