<?php

/**
 * Fill doctors.mis_dr_code from Doctor_Consolidated.csv.
 *
 * Narrow on purpose: it reads two columns, the consultant name and the MIS
 * code, and writes one column. Nothing else on the row is touched.
 *
 * Matching is by exact name after normalisation (punctuation, case and
 * repeated spaces are folded). It does not fuzzy match, because writing
 * another consultant's code onto a doctor is worse than leaving it blank.
 * Rows that do not resolve are reported and skipped.
 *
 * Usage:
 *   php database/seeders/import_mis_dr_code.php --dry-run
 *   php database/seeders/import_mis_dr_code.php
 */

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$app = require_once $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$dry = in_array('--dry-run', $argv, true);
$csvPath = $root.'/Doctor_Consolidated.csv';

if (! is_file($csvPath)) {
    fwrite(STDERR, "Doctor_Consolidated.csv not found at {$csvPath}\n");
    exit(1);
}

if (! Schema::hasColumn('doctors', 'mis_dr_code')) {
    fwrite(STDERR, "doctors.mis_dr_code does not exist - run migrations first\n");
    exit(1);
}

/** Fold a name for comparison: drop punctuation, case and stray spacing. */
$normalise = function (string $value): string {
    $value = str_replace(["\u{2019}", "\u{2018}"], "'", $value);
    $value = preg_replace('/[^A-Za-z0-9 ]+/', ' ', $value) ?? '';
    $value = preg_replace('/\s+/', ' ', $value) ?? '';

    return mb_strtolower(trim($value));
};

$handle = fopen($csvPath, 'rb');
$headers = fgetcsv($handle);
$headers = array_map(fn ($h) => trim((string) $h), $headers);

$nameCol = array_search('Consultant Name', $headers, true);
$codeCol = array_search('mis_dr_code', $headers, true);

if ($nameCol === false || $codeCol === false) {
    fwrite(STDERR, "CSV is missing 'Consultant Name' or 'mis_dr_code'\n");
    exit(1);
}

// ------------------------------------------------------------- read the CSV --
$source = [];
while (($line = fgetcsv($handle)) !== false) {
    $name = trim((string) ($line[$nameCol] ?? ''));
    $code = trim((string) ($line[$codeCol] ?? ''));

    if ($name === '') {
        continue;
    }

    // A doctor can appear on more than one row; keep the first coded one.
    $key = $normalise($name);

    if ($code === '' && isset($source[$key])) {
        continue;
    }

    if ($code === '') {
        $source[$key] ??= ['name' => $name, 'code' => null];
        continue;
    }

    $source[$key] = ['name' => $name, 'code' => $code];
}
fclose($handle);

echo 'rows with a named consultant: '.count($source)."\n";

/**
 * Deliberately left alone.
 *
 * The file carries two rows for the oncologist - "Dr. Anwar Hossain" (A00004)
 * and "Dr. Anowar Hossain / Medical Oncology / A 48491" (A00047) - and the
 * database has a single record, id 5, with no BMDC number. There is not enough
 * in the file to say which code belongs to the live record, and a wrong code
 * is worse than an empty one. Left blank until the mapping is confirmed.
 */
const SKIP_DOCTOR_IDS = [5];

// ------------------------------------------------------- match to the doctors --
$doctors = DB::table('doctors')->orderBy('id')->get(['id', 'name', 'slug', 'is_active', 'mis_dr_code'])->all();
$byName = [];

foreach ($doctors as $doctor) {
    $byName[$normalise($doctor->name)][] = $doctor;
}

$plan = [];
$skipped = [];

foreach ($source as $key => $row) {
    $matches = $byName[$key] ?? [];

    if (count($matches) === 1) {
        if (in_array($matches[0]->id, SKIP_DOCTOR_IDS, true)) {
            $skipped[] = [$row, 'on hold by request - see SKIP_DOCTOR_IDS'];
            continue;
        }

        $plan[] = ['doctor' => $matches[0], 'csv' => $row];
    } elseif (count($matches) > 1) {
        $skipped[] = [$row, 'ambiguous: '.count($matches).' doctors share this name'];
    } else {
        $skipped[] = [$row, 'no doctor in the database with this name'];
    }
}

// Doctors in the database that the file does not mention at all.
$matchedIds = array_map(fn ($p) => $p['doctor']->id, $plan);
$notInFile = array_filter($doctors, fn ($d) => ! in_array($d->id, $matchedIds, true));

// ----------------------------------------------------------------- report ----
$toWrite = array_filter($plan, fn ($p) => $p['csv']['code'] !== null);
$same = array_filter($plan, fn ($p) => $p['csv']['code'] !== null
    && (string) $p['doctor']->mis_dr_code === (string) $p['csv']['code']);
$change = array_filter($plan, fn ($p) => $p['csv']['code'] !== null
    && (string) $p['doctor']->mis_dr_code !== (string) $p['csv']['code']);

echo 'matched to a doctor: '.count($plan)."\n";
echo '  already correct: '.count($same)."\n";
echo '  to set: '.count($change)."\n";
echo 'source row has no code: '.(count($plan) - count($toWrite))."\n\n";

foreach ($change as $p) {
    $from = $p['doctor']->mis_dr_code === null ? '(empty)' : $p['doctor']->mis_dr_code;
    printf("  set  id=%-4d %-48s %s -> %s\n", $p['doctor']->id, $p['doctor']->name, $from, $p['csv']['code']);
}

if ($skipped) {
    echo "\nskipped (no code written):\n";
    foreach ($skipped as [$row, $why]) {
        printf("  %-48s %-12s %s\n", $row['name'], $row['code'] ?? '(none)', $why);
    }
}

if ($notInFile) {
    echo "\ndoctors in the database but not in the file:\n";
    foreach ($notInFile as $d) {
        printf("  id=%-4d active=%d %-48s current=%s\n",
            $d->id, $d->is_active, $d->name, $d->mis_dr_code ?? '(empty)');
    }
}

if ($dry) {
    echo "\nDRY RUN - nothing written\n";
    exit(0);
}

// ------------------------------------------------------------------ write ----
$written = 0;

DB::transaction(function () use ($toWrite, &$written): void {
    foreach ($toWrite as $p) {
        DB::table('doctors')->where('id', $p['doctor']->id)->update([
            'mis_dr_code' => $p['csv']['code'],
            'updated_at'  => now(),
        ]);
        $written++;
    }
});

echo "\nupdated: {$written}\n";
