<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\FRONTEND\Models\CriticalCareContent;
use Modules\FRONTEND\Support\CriticalCareUnitPages;

/**
 * Content for the /critical-care page.
 *
 * The reference markup carried one description repeated across all five
 * care levels - every unit was labelled "Intensive Care Unit" with the
 * same sentence, which reads as filler. Each level below describes what
 * that unit is actually for.
 *
 * Safe to re-run: keyed on type + title.
 */
class CriticalCareContentSeeder extends Seeder
{
    /**
     * The stages a patient moves through, shown as "Critical Care at AMZ".
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    public const MOMENTS = [
        ['01', 'Emergency Department', 'Patients move from Emergency into the unit that fits them.'],
        ['02', 'Diagnostics & Imaging', 'In-house labs and imaging keep support close to the bedside.'],
        ['03', 'Operation Theatre', 'Theatre and recovery sit with critical care under one roof.'],
        ['04', 'Cath Lab', 'Cardiac procedures without leaving the hospital.'],
        ['05', 'Blood Bank', 'Life-saving support is never far from the team.'],
    ];

    /**
     * Levels of care. `lead` is the unit's full name, `body` describes the
     * patients it is there for.
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string, 7: string}>
     */
    public const LEVELS = [
        [
            '01 · FEATURED UNIT',
            'ICU',
            'icu',
            'Intensive Care Unit',
            'Ventilator-ready beds and 24/7 critical care doctors for adults who need support from life-saving devices, close observation and coordinated multi-specialist care.',
            'Explore ICU',
            '/critical-care/icu',
            '/assets/images/pages/cc-hero-main.jpg',
        ],
        [
            '02',
            'CCU',
            'ccu',
            'Coronary Care Unit',
            'Heart-focused intensive care beside our Cath Lab, for heart attack, heart failure and rhythm problems that need continuous cardiac monitoring and management under an interventional cardiologist.',
            'Explore CCU',
            '/critical-care/ccu',
            '/assets/images/pages/cc-hero-nurse.jpg',
        ],
        [
            '03',
            'HDU',
            'hdu',
            'High Dependency Unit',
            'When a patient’s clinical condition requires intensive monitoring, special medical equipment, bedside 24/7 medical team and nursing care — more than a ward, or a step down from ICU support.',
            'Explore HDU',
            '/critical-care/hdu',
            '/assets/images/pages/cc-hero-station.jpg',
        ],
        [
            '04',
            'NICU',
            'nicu',
            'Neonatal Intensive Care Unit',
            'Newborns with critical conditions who need warmers, incubators, breathing and feeding support, intense nursing care and a neonatologist’s continuous advice and management.',
            'Explore NICU',
            '/critical-care/nicu',
            '/assets/images/pages/cc-hero-nurse.jpg',
        ],
        [
            '05',
            'Surgical HDU',
            'post-operative-care',
            'Post-Operative High Dependency Care',
            'After critical and complex surgery for high-risk patients, with close monitoring of pain, wounds, fluids and vital signs in the critical first hours. Also for patients who need pre-operative medical care to stabilize before a safe surgery.',
            'Explore Surgical HDU',
            '/critical-care/post-operative-care',
            '/assets/images/pages/cc-hero-station.jpg',
        ],
    ];

    /**
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    public const STEPS = [
        ['01', 'Assessment', 'Specialist physicians assess the patient’s status and their immediate needs.'],
        ['02', 'The Right Unit', 'Moving to the unit best suited to the patient.'],
        ['03', 'Continuous Monitoring', 'Round-the-clock observation, support and clinical review.'],
        ['04', 'Treatment & Clinical Review', 'Care is adjusted as the condition changes.'],
        ['05', 'Recovery', 'The team plans what comes next.'],
    ];

    /**
     * @var array<int, array{0: string, 1: string}>
     */
    public const FAQS = [
        ['What is critical care?', 'A level of care for patients who need closer monitoring and support than a general ward provides.'],
        ['Which level of care will a patient need?', 'This is assessed by the treating medical team based on the patient and how their condition is progressing.'],
        ['Who provides critical care?', 'A coordinated team of critical care specialists, nurses and supporting clinical professionals.'],
        ['How is a patient monitored?', 'Monitoring is tailored to the patient and reviewed regularly by the clinical team.'],
        ['Can family members visit?', 'Visiting guidance depends on patient safety and clinical needs. The nursing team can explain what applies.'],
        ['How long does critical care take?', 'This varies considerably between patients and depends on the underlying condition and recovery.'],
    ];

    public function run(): void
    {
        foreach (self::MOMENTS as $index => [$number, $title, $body]) {
            $this->store(CriticalCareContent::MOMENT, [
                'number' => $number,
                'title' => $title,
                'body' => $body,
                'sort_order' => $index + 1,
            ]);
        }

        foreach (self::LEVELS as $index => [$number, $title, $slug, $lead, $body, $actionText, $actionUrl, $image]) {
            $this->store(CriticalCareContent::LEVEL, [
                'number' => $number,
                'title' => $title,
                'slug' => $slug,
                'lead' => $lead,
                'body' => $body,
                'image' => $image,
                'meta' => CriticalCareUnitPages::meta($slug),
                'action_text' => $actionText,
                'action_url' => $actionUrl,
                'sort_order' => $index + 1,
            ]);
        }

        foreach (self::STEPS as $index => [$number, $title, $body]) {
            $this->store(CriticalCareContent::STEP, [
                'number' => $number,
                'title' => $title,
                'body' => $body,
                'sort_order' => $index + 1,
            ]);
        }

        foreach (self::FAQS as $index => [$title, $body]) {
            $this->store(CriticalCareContent::FAQ, [
                'title' => $title,
                'body' => $body,
                'sort_order' => $index + 1,
            ]);
        }
    }

    /** @param  array<string, mixed>  $attributes */
    private function store(string $type, array $attributes): void
    {
        CriticalCareContent::query()->updateOrCreate(
            ['type' => $type, 'title' => $attributes['title']],
            array_merge($attributes, ['type' => $type, 'is_active' => true]),
        );
    }
}
