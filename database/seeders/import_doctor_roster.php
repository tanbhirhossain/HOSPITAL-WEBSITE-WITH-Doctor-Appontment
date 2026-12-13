<?php

/**
 * One-off importer for the consultant roster.
 *
 * Reads doctor_data.json (built by build_data.py from Doctor.csv) and applies
 * it to the doctors table. Run with --dry-run first; it prints the plan and
 * writes nothing.
 *
 * Idempotent. Doctors listed for update carry their database id; doctors listed
 * for creation are matched by name and then by slug before anything is
 * inserted, so a second run updates in place rather than duplicating. (The
 * first version matched creates on payload id alone and triple-inserted every
 * new consultant across repeated runs.)
 *
 * What it does NOT touch: profile photos, fees, schedules, ratings, gender
 * and anything else not present in the source file.
 */

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$app = require_once $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

$dry = in_array('--dry-run', $argv, true);
$payload = json_decode(file_get_contents($root.'/doctor_data.json'), true);

if (! is_array($payload)) {
    fwrite(STDERR, "doctor_data.json missing or unreadable\n");
    exit(1);
}

$say = fn (string $line) => print($line."\n");

// ---------------------------------------------------------------- schema ---
if (! Schema::hasColumn('doctors', 'sort_order')) {
    $say('adding doctors.sort_order');
    if (! $dry) {
        Schema::table('doctors', function ($table): void {
            $table->unsignedInteger('sort_order')->nullable()->after('is_featured');
        });
    }
} else {
    $say('doctors.sort_order already present');
}

// ----------------------------------------------------------- departments ---
$deptOrder = [
    'Medicine' => 1, 'Gynecology & Obstetrics' => 2, 'Cardiology' => 3,
    'Hepatobiliary & Pancreatic Surgery' => 4, 'Pediatrics' => 5,
    'General, Laparoscopic & Laser Surgery' => 6, 'Colorectal Surgery' => 7,
    'Plastic, Aesthetic & Laser Surgery' => 8, 'Pediatric Surgery' => 9,
    'Orthopedics' => 10, 'Neurosurgery' => 11, 'ENT' => 12, 'Urology' => 13,
    'Nephrology' => 14, 'Thoracic Surgery' => 15, 'Surgical Oncology' => 16,
    'Oncology' => 17, 'Neuro Medicine' => 18, 'Respiratory Medicine' => 19,
    'Hepatology & Gastroenterology' => 20, 'Liver & Gastroenterology' => 21, 'Dermatology & Venereology' => 21,
    'Hematology' => 22, 'Pediatric Hematology and Oncology' => 23,
    'Vascular Surgery' => 24, 'Psychiatry' => 25,
    'Diabetes, Hormone & Nutrition' => 26, 'Physical Medicine & Rehabilitation' => 27,
    'Interventional Pain Medicine' => 28,
];

$deptIds = [];
foreach (DB::table('departments')->get(['id', 'title']) as $d) {
    $deptIds[$d->title] = $d->id;
    if (isset($deptOrder[$d->title])) {
        if (! $dry) {
            DB::table('departments')->where('id', $d->id)
                ->update(['sort_order' => $deptOrder[$d->title], 'updated_at' => now()]);
        }
    }
}
$say('departments re-ordered: '.count($deptOrder));

// --------------------------------------------------------------- helpers ---
$uniqueSlug = function (string $name, array $taken): string {
    $base = Str::slug($name);
    $slug = $base;
    $i = 2;
    while (in_array($slug, $taken, true)) {
        $slug = $base.'-'.$i++;
    }

    return $slug;
};

$takenSlugs = DB::table('doctors')->pluck('slug')->all();

// --------------------------------------------------------------- experts ---
// The most important expertise line is the first one; the rest become rows
// so the profile page can list them. Long prose lines are kept whole.
$expertiseRows = function (array $row): array {
    // build_data.py already split the cell; re-splitting here would only
    // duplicate that logic and risk the two disagreeing.
    $list = $row['expertise_list'] ?? [];

    // No cap. An earlier version sliced at 40, which silently dropped the
    // last eight areas of the doctor with the longest list - a truncation
    // the page could not show, because it looked like a short list.
    return array_values(array_filter(array_map(
        fn ($t) => trim((string) $t),
        is_array($list) ? $list : [],
    ), fn ($t) => $t !== ''));
};

// ---------------------------------------------------------------- updates ---
$updated = 0;
foreach ($payload['updates'] as $row) {
    $id = (int) $row['db_id'];
    $before = DB::table('doctors')->find($id);
    if (! $before) {
        $say("skip update: id {$id} not found");
        continue;
    }

    $fields = [
        'name' => $row['name'],
        'specialty' => $row['specialty'] ?: ($row['department'] ?? null),
        'designation' => $row['designation'] ?: $before->designation,
        'qualification' => $row['qualification'] ?: $before->qualification,
        'hospital_name' => $row['hospital_name'] ?: $before->hospital_name,
        'sort_order' => $row['sort_order'],
        'updated_at' => now(),
    ];
    if ($row['experience_years'] !== null) {
        $fields['experience_years'] = $row['experience_years'];
    }
    if (! empty($row['bmdc']) && Schema::hasColumn('doctors', 'bmdc_reg_no')) {
        $fields['bmdc_reg_no'] = $row['bmdc'];
    }

    $lines = $expertiseRows($row);

    if (! $dry) {
        DB::transaction(function () use ($id, $fields, $lines): void {
            DB::table('doctors')->where('id', $id)->update($fields);
            DB::table('doctor_expertises')->where('doctor_id', $id)->delete();
            foreach ($lines as $i => $title) {
                DB::table('doctor_expertises')->insert([
                    'doctor_id' => $id,
                    'title' => mb_substr($title, 0, 300),
                    'description' => '',
                    'icon' => '',
                    'sort_order' => ($i + 1) * 10,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
    $updated++;
}
$say("doctors updated: {$updated}");

// ---------------------------------------------------------------- creates ---
$created = 0;
foreach ($payload['creates'] as $row) {
    $deptId = $deptIds[$row['department']] ?? null;
    if (! $deptId) {
        $say("skip create {$row['name']}: department '{$row['department']}' not found");
        continue;
    }

    $slug = $uniqueSlug($row['name'], $takenSlugs);
    $takenSlugs[] = $slug;

    $fields = [
        'department_id' => $deptId,
        'name' => $row['name'],
        'slug' => $slug,
        'designation' => $row['designation'],
        'specialty' => $row['specialty'] ?: $row['department'],
        'qualification' => $row['qualification'],
        'hospital_name' => $row['hospital_name'] ?: 'AMZ Hospital Ltd.',
        'location' => 'Uttar Badda, Dhaka',
        'experience_years' => $row['experience_years'],
        'sort_order' => $row['sort_order'],
        'is_active' => true,
        'is_featured' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ];
    if (! empty($row['bmdc']) && Schema::hasColumn('doctors', 'bmdc_reg_no')) {
        $fields['bmdc_reg_no'] = $row['bmdc'];
    }

    // Re-runs must not duplicate. Matching on the payload id alone (the
    // original behaviour) inserted every new doctor again on each run, which
    // is how the roster ended up with three copies of each.
    $existing = DB::table('doctors')->where('name', $row['name'])->first()
        ?? DB::table('doctors')->where('slug', Str::slug($row['name']))->first();

    if ($existing) {
        $fields['slug'] = $existing->slug;
        unset($fields['created_at']);
        $lines = $expertiseRows($row);
        if (! $dry) {
            DB::transaction(function () use ($fields, $lines, $existing): void {
                DB::table('doctors')->where('id', $existing->id)->update($fields);
                DB::table('doctor_expertises')->where('doctor_id', $existing->id)->delete();
                foreach ($lines as $i => $title) {
                    DB::table('doctor_expertises')->insert([
                        'doctor_id' => $existing->id,
                        'title' => mb_substr($title, 0, 300),
                        'description' => '',
                        'icon' => '',
                        'sort_order' => ($i + 1) * 10,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        }
        $say("  matched existing: {$row['name']} (id {$existing->id})");
        $created++;

        continue;
    }

    if ($dry) {
        $say("  would create: {$row['name']} -> {$row['department']} (#{$row['sort_order']})");
    } else {
        $lines = $expertiseRows($row);
        DB::transaction(function () use ($fields, $lines): void {
            $id = DB::table('doctors')->insertGetId($fields);
            foreach ($lines as $i => $title) {
                DB::table('doctor_expertises')->insert([
                    'doctor_id' => $id,
                    'title' => mb_substr($title, 0, 300),
                    'description' => '',
                    'icon' => '',
                    'sort_order' => ($i + 1) * 10,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
    $created++;
}
$say("doctors added or matched: {$created}");

// ------------------------------------------------------------- deactivate ---
// Present in the database but absent from the official roster. Hidden from
// the public pages, not deleted: the rows keep their schedules and expertise
// so this is reversible with a single UPDATE.
$deactivated = 0;
foreach ($payload['deactivate_ids'] as $id) {
    $doc = DB::table('doctors')->find($id);
    if (! $doc) {
        continue;
    }
    if (! $dry) {
        DB::table('doctors')->where('id', $id)
            ->update(['is_active' => false, 'updated_at' => now()]);
    }
    $say("  deactivated: {$doc->name}");
    $deactivated++;
}
$say("doctors deactivated: {$deactivated}");

$say($dry ? "\nDRY RUN - nothing written" : "\nDONE");
