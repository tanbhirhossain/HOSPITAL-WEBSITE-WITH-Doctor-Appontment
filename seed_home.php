<?php
/**
 * Home page content — AMZ Website Content (template format), Section 2.
 *
 * Only copy is written. Layout, variant keys and every unrelated row are
 * left exactly as they were. Backups: storage/backups/database-before-content-*
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Modules\DOCTOR\Models\PageSection;
use Illuminate\Support\Facades\Cache;

$now = now();
$changed = [];
$created = [];

/** Upsert one global page_sections row (department_id IS NULL) by section_key. */
function putSection(string $key, array $fields, array &$changed, array &$created): void
{
    $q = DB::table('page_sections')->where('section_key', $key)->whereNull('department_id');
    $row = $q->first();

    $fields['updated_at'] = now();

    if ($row) {
        $q->update($fields);
        $changed[] = $key;
    } else {
        // Minimal viable row: the table requires a title.
        $fields['section_key'] = $key;
        $fields['is_active'] = true;
        $fields['created_at'] = now();
        DB::table('page_sections')->insert($fields);
        $created[] = $key;
    }
}

// ─────────────────────────── Section 1 — Hero ───────────────────────────
putSection('hero', [
    'title'    => 'Turning hope into **Life**',
    'subtitle' => null,
], $changed, $created);

// ─────────────────── Section 2 — Departments (EXPLORE CARE) ──────────────
putSection('departments', [
    'badge'    => 'EXPLORE CARE',
    'title'    => 'Departments',
    'subtitle' => 'Specialist care for every stage of life: 28 departments, one hospital.',
    'primary_button_text' => 'See All',
    'primary_button_url'  => '/departments',
], $changed, $created);

// ─────────────────── Section 3 — Centres of Excellence ──────────────────
putSection('centres', [
    'title'    => 'Centres of Excellence',
    'subtitle' => 'Focused care for special needs, with the right specialists, tests and treatment in one place.',
    'primary_button_text' => 'See All Centers',
    'primary_button_url'  => '/centres',
], $changed, $created);

// ────────────────────────── Section 4 — Health Packages ─────────────────
putSection('packages', [
    'title'    => 'Health Packages',
    'subtitle' => 'Find problems early. Simple check-ups, clear reports, mostly in one visit.',
], $changed, $created);

// ─────────────────────── Section 5 — AMZ News and Media ─────────────────
putSection('news', [
    'title'    => 'AMZ News And Media',
    'primary_button_text' => 'View All',
    'primary_button_url'  => '/news',
], $changed, $created);

// ────────────────────────── Section 6 — Recent Blogs ────────────────────
putSection('blogs', [
    'title'    => 'Recent Blogs',
    'primary_button_text' => 'View All',
    'primary_button_url'  => '/blogs',
], $changed, $created);

// ─────────────────────── Section 7 — AMZ Corporate Services ─────────────
putSection('corporate', [
    'title'    => 'AMZ Corporate Services',
    'subtitle' => 'One-Stop Service Desk: for corporate clients, referred patients and patients from abroad, AMZ runs a dedicated One-Stop Service Desk in the hospital atrium. The desk helps with appointments, admission, billing and reports in one place, so your team gets quick, smooth service. Open 9:00 AM to 5:00 PM, except government holidays. Banks, companies and institutions across Bangladesh and abroad trust AMZ for their staff health care.',
], $changed, $created);

// ───────────────────────── Section 8 — Patient Stories ──────────────────
putSection('stories', [
    'title'    => 'Patient **Stories**',
    'subtitle' => 'Real experiences, shared with permission by our patients and their families.',
], $changed, $created);

// ────────────────────────── Section 9 — Numbers strip ───────────────────
// Doc values that are confirmed: 70+ doctors, 100 beds, 8+ years.
// Patients treated has no verified figure in the document ("[CONFIRM]"), so the
// current site value is kept rather than inventing one.
$stats = [
    'Specialist doctors' => '70+',
    'Hospital beds'      => '100',
    'Years of practice'  => '8+',
];
foreach ($stats as $label => $value) {
    DB::table('site_stats')->where('label', $label)->update(['value' => $value, 'updated_at' => $now]);
}

// ──────────────── Quick tile: Report Download points at the report page ──
DB::table('quick_actions')
    ->where('url', '/heart-health-guide')
    ->update(['url' => '/online-report', 'updated_at' => $now]);

// ───────────────────────────── Highlight phrases ────────────────────────
// The hero/stories headings carry **markup**, so the old separate highlight
// settings are cleared to stop them double-applying.
DB::table('site_settings')->whereIn('key', ['hero.highlight'])->delete();

Cache::flush();

echo "UPDATED page_sections (" . count($changed) . "): " . implode(', ', $changed) . "\n";
echo "CREATED page_sections (" . count($created) . "): " . (implode(', ', $created) ?: '-') . "\n";
