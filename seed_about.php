<?php
/**
 * About page content — AMZ Website Content (template format), Section 3.
 *
 * Copy only. Payload `items` keep their existing icon keys so the design is
 * untouched; only title/body text changes. Item counts match the doc.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

function upd(string $key, array $fields): void
{
    $fields['updated_at'] = now();
    DB::table('page_sections')->where('section_key', $key)->whereNull('department_id')->update($fields);
}

// ── Section 1 — Hero ────────────────────────────────────────────────────
// Badge needs a "verified patient number" the document leaves unconfirmed, so
// the existing badge is left as it is.
upd('about.hero', [
    'title'    => 'About AMZ Hospital',
    'subtitle' => 'An ISO-certified 100-bed hospital in Dhaka. Timely service, affordable cost and care with dignity.',
]);

// ── Section 2 — Mission & Vision ────────────────────────────────────────
upd('about.mission', [
    'badge' => 'MISSION & VISION',
    'title' => 'Guiding Principles That Shape Every Patient Journey',
    'payload' => json_encode(['items' => [
        [
            'icon'  => 'target',
            'title' => 'Our Mission',
            'body'  => "To turn a patient's pain into strength. With every step, we stand beside our patients, removing barriers and helping them return to a life of health and confidence.",
        ],
        [
            'icon'  => 'eye',
            'title' => 'Our Vision',
            'body'  => 'To be an inspiring example of what a truly good hospital experience should be.',
        ],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 3 — Our Values (6 cards) ────────────────────────────────────
upd('about.values', [
    'badge' => 'OUR VALUES',
    'title' => 'What We Stand For',
    'payload' => json_encode(['items' => [
        ['icon' => 'shield',      'title' => 'Integrity',            'body' => 'Honest advice, clear information and transparent billing.'],
        ['icon' => 'hand-heart',  'title' => 'Dignity and Respect',  'body' => 'Every patient and family is treated with respect, privacy and courtesy.'],
        ['icon' => 'heart',       'title' => 'Compassion',           'body' => 'We listen, explain in simple words and care for the whole family.'],
        ['icon' => 'clock',       'title' => 'Timeliness',           'body' => 'Quick response in emergency and no unnecessary waiting.'],
        ['icon' => 'target',      'title' => 'Affordability',        'body' => 'Quality care at a cost families can manage.'],
        ['icon' => 'users',       'title' => 'Teamwork',             'body' => 'Doctors, nurses and staff work as one team around each patient.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 4 — Why Patients Choose AMZ (6 cards) ───────────────────────
upd('about.why', [
    'badge' => 'WHY AMZ',
    'title' => 'Why Patients Choose AMZ',
    'payload' => json_encode(['items' => [
        ['icon' => 'users',   'title' => 'Experienced Specialists',    'body' => '70+ professors and consultants across 28 departments.'],
        ['icon' => 'layers',  'title' => 'Everything Under One Roof',  'body' => 'Emergency, ICU, OT, cath lab, lab, imaging, blood bank and pharmacy in the same building.'],
        ['icon' => 'activity','title' => 'Critical Care Ready',        'body' => 'ICU, CCU, HDU and NICU with round-the-clock doctors and nurses.'],
        ['icon' => 'eye',     'title' => 'Care Explained Clearly',     'body' => 'Treatment plans explained in plain words, with your questions answered.'],
        ['icon' => 'clock',   'title' => '24/7 Emergency',             'body' => 'Emergency room, ambulance and hotline 10699, day and night.'],
        ['icon' => 'target',  'title' => 'Affordable Care',            'body' => 'Timely treatment at a cost families can manage.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 5 — Message from the Chairman ───────────────────────────────
upd('about.chairman', [
    'badge'    => 'Message from the Chairman',
    'title'    => 'Where Clinical Excellence Meets Medical Ethics',
    'subtitle' => '"Since our inception, AMZ Hospital Ltd. has been guided by a singular, foundational vision: to bridge healthcare gaps and establish an institution where clinical excellence meets unwavering medical ethics."',
    'payload'  => json_encode(['items' => [
        ['body' => 'As the Chairman, my focus is to ensure that our hospital remains a sanctuary of trust, safety, and superior clinical governance. We do not measure our success merely by numbers, but by the lives we restore, the hopes we rebuild, and the strict safety standards we uphold across our clinical departments. By bringing together a distinguished panel of over 70 world-class consultants and medical professionals, we have built a multi-disciplinary framework capable of managing the most complex medical challenges with compassion and absolute integrity.'],
        ['body' => 'Healthcare is a noble responsibility. We remain deeply committed to advancing medical practices in Bangladesh, continuously refining our clinical protocols, and ensuring that every patient who walks through our doors receives transparent, evidence-based care. Thank you for placing your invaluable trust in AMZ Hospital. We are honored to be your partner on your journey to health and wellness.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 6 — Message from the Managing Director ──────────────────────
upd('about.md', [
    'badge'    => 'Message from the Managing Director',
    'title'    => 'Built on the Foundation of Trust, Partnership and Excellence',
    'subtitle' => '"Exceptional healthcare is not a performance by any single institution — it is a well-coordinated ecosystem of care."',
    'payload'  => json_encode(['items' => [
        ['body' => 'At AMZ Hospital Ltd., our growth has never been an individual pursuit — it has been a collective vision, built on the foundation of trust, partnership and excellence. Today, we operate an ISO-certified, state-of-the-art facility — with 100 bed-capacity, fully compliant with national regulatory bodies. It is anchored by 28 multi-specialty clinical departments, 7 highly specialized Centers of Excellence, cutting-edge diagnostic laboratories and advanced surgical infrastructure benchmarked against international standards.'],
        ['body' => 'Yet what truly distinguishes us is our philosophy: we believe that exceptional healthcare is not a performance by any single institution — it is a well-coordinated ecosystem of care. That is why partnership lies at the heart of everything we do. We actively welcome and cultivate collaborations with corporate clients, healthcare partners, and allied service providers who share our commitment to patient-centered excellence. Together, we are building a one-stop healthcare umbrella — where patients can access the full spectrum of services under one roof, saving precious time and finding genuine reassurance in moments of need.'],
        ['body' => 'Strategic growth and enterprise value, for us, mean expanding our capacity to serve — deeper, faster, and with greater reliability. AMZ Hospital is not just a destination for treatment — it is your trusted healthcare partner.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 7 — Message from the CEO ────────────────────────────────────
upd('about.ceo', [
    'badge'    => 'Message from the CEO',
    'title'    => 'Every Second Counts — Every Patient Deserves the Best',
    'subtitle' => '"My promise to you is that our team will remain relentless in delivering the highest standard of service at every single touchpoint."',
    'payload'  => json_encode(['items' => [
        ['body' => 'Our day-to-day operations are centered around a fundamental truth: every second counts, and every patient deserves seamless, high-quality care.'],
        ['body' => "As CEO, my core objective is to drive continuous modernization of our hospital's physical and technological capabilities — leading an agile, highly coordinated operational team that translates our strategic vision into flawless bedside care. From round-the-clock emergency response to streamlined inpatient and outpatient services, we are dedicated to maximising clinical efficiency and eliminating friction for our patients and their families."],
        ['body' => 'We foster a culture of active empathy, continuous capacity building, and operational precision. Every protocol we implement is designed with a patient-first approach — guaranteeing demand-based treatment at an affordable cost, offering safety and comfort.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 8 — Our Facilities (caption text only, images unchanged) ────
$facilityCaptions = [
    'Hospital Exterior'     => 'AMZ Hospital Ltd.',
    'Reception'             => 'Help desk and patient registration',
    'Consultation Rooms'    => 'Specialist chambers',
    'Operation Theatre'     => 'Modern operation theatres with recovery area',
    'ICU'                   => 'Intensive care with 24/7 monitoring',
    'Patient Rooms'         => 'Cabins and wards for comfortable recovery',
    'Diagnostic Facilities' => 'In-house laboratory and imaging',
];
$fac = DB::table('page_sections')->where('section_key','about.facilities')->whereNull('department_id')->first();
if ($fac) {
    $pl = json_decode($fac->payload ?? 'null', true) ?: [];
    foreach (($pl['items'] ?? []) as $i => $item) {
        $t = $item['title'] ?? '';
        if (isset($facilityCaptions[$t])) {
            $pl['items'][$i]['caption'] = $facilityCaptions[$t];
        }
    }
    upd('about.facilities', [
        'badge'   => 'OUR FACILITIES',
        'title'   => 'A Healing Environment Built for You',
        'payload' => json_encode($pl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

// ── Section 9 — Trust & Quality (5 cards) ───────────────────────────────
upd('about.trust', [
    'badge' => 'TRUST & QUALITY',
    'title' => 'Our Commitment to Standards',
    'payload' => json_encode(['items' => [
        ['icon' => 'file-check',      'title' => 'Accreditation',     'body' => 'Licensed by the Directorate General of Health Services (DGHS).'],
        ['icon' => 'clipboard-check', 'title' => 'Certification',     'body' => 'ISO certified for quality management.'],
        ['icon' => 'users',           'title' => 'Medical Expertise', 'body' => 'Professors and senior consultants working as one team for each patient.'],
        ['icon' => 'scan',            'title' => 'Modern Technology', 'body' => 'Cath lab, CT scan, dialysis, critical care and a full diagnostic lab in-house.'],
        ['icon' => 'heart',           'title' => 'Patient Experience','body' => 'Clear information, respectful staff and every complaint recorded and answered.'],
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

// ── Section 10 — Closing banner ─────────────────────────────────────────
upd('about.cta', [
    'title'    => 'Your Health Deserves Thoughtful Care.',
    'subtitle' => 'Find the right doctor and book your visit in a few steps.',
]);

Cache::flush();
echo "About page content applied.\n";
foreach (DB::table('page_sections')->where('section_key','like','about.%')->whereNull('department_id')->orderBy('section_key')->get() as $r) {
    echo "  [{$r->section_key}] ".mb_substr((string)$r->title,0,58)."\n";
}
