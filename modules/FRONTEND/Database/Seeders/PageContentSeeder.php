<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\HealthPackage;
use Modules\SITE\Models\HeroSlide;
use Modules\FRONTEND\Models\Partner;
use Modules\FRONTEND\Models\QuickAction;
use Modules\SITE\Models\SiteSetting;
use Modules\FRONTEND\Models\SiteStat;
use Modules\FRONTEND\Models\Testimonial;
use Modules\FRONTEND\Support\PageContent;

/**
 * Seeds the public site with the content the pages carry today.
 *
 * This is deliberately the *only* content seeder that runs. The DOCTOR
 * module's doctor / schedule / expertise seeders are full of placeholder
 * records (random ratings, invented rotas) and are left registered-out of
 * `ModuleSeeder`; clinical records belong in the admin panel, not in a
 * seeder. Departments, doctors and symptoms are therefore empty on a fresh
 * install and the pages render their empty states until an editor adds
 * real ones.
 *
 * Every entry below is `updateOrCreate`, so re-running is safe.
 */
class PageContentSeeder extends Seeder
{
    /** Rotating hero artwork. */
    public const HERO_SLIDES = [
        ['title' => 'AMZ Hospital', 'image' => '/assets/images/hero-hospital.jpg', 'alt_text' => 'The AMZ Hospital building', 'sort_order' => 1],
        ['title' => 'Patient care', 'image' => '/assets/images/hero-care.jpg', 'alt_text' => 'A clinician with a patient', 'sort_order' => 2],
        ['title' => 'Diagnostics', 'image' => '/assets/images/hero-services.jpg', 'alt_text' => 'AMZ Hospital diagnostic services', 'sort_order' => 3],
    ];

    /**
     * Shortcut tiles over the hero. A `|` marks the authored line break so
     * the card keeps its two-line rhythm on desktop.
     */
    public const QUICK_ACTIONS = [
        ['label' => 'Home Sample|Collection', 'url' => '/appointment', 'icon' => '/assets/icons/quick-home-sample.svg', 'sort_order' => 1],
        ['label' => 'Report|Download', 'url' => '/heart-health-guide', 'icon' => '/assets/icons/quick-report.svg', 'sort_order' => 2],
        ['label' => 'Critical Care', 'url' => '/critical-care', 'icon' => '/assets/icons/quick-critical-care.svg', 'sort_order' => 3],
        ['label' => 'Emergency|Call', 'url' => 'tel:10699', 'icon' => '/assets/icons/quick-emergency.svg', 'sort_order' => 4],
    ];

    /**
     * Centres of excellence — six homepage cards, each with a matching
     * photograph. Links that have a department land there; the rest open
     * the centre's own page under /centers-of-excellence/{slug}.
     */
    public const CENTRES = [
        [
            'title' => 'Cardiac Center',
            'slug' => 'cardiac-center',
            'description' => 'Coordinated expertise for heart and cardiovascular care.',
            'body' => "The Cardiac Center brings cardiologists, diagnostic imaging and interventional facilities together around one patient journey. From prevention and diagnosis through to treatment and follow-up, care is planned around your assessed needs rather than a departmental boundary.",
            'image' => '/assets/images/center-cardiac.jpg',
            'link_url' => '/departments/cardiology',
            'sort_order' => 1,
        ],
        [
            'title' => 'Oncology Center',
            'slug' => 'oncology-center',
            'description' => 'Specialized oncology information and care pathways.',
            'body' => "The Oncology Center coordinates specialist review, diagnostics and treatment planning for patients with cancer-related concerns. Care pathways are discussed openly so you understand each stage before it begins.",
            'image' => '/assets/images/center-oncology.jpg',
            'link_url' => '/departments/oncology',
            'sort_order' => 2,
        ],
        [
            'title' => 'Mother & Child Center',
            'slug' => 'mother-child-center',
            'description' => 'Focused care for mothers, children and growing families.',
            'body' => "The Mother & Child Center supports families through pregnancy, childbirth and early childhood. Obstetric, gynaecological and paediatric expertise is coordinated so care continues smoothly as your family's needs change.",
            'image' => '/assets/images/center-mother.jpg',
            'link_url' => '/departments/gynecology-obstetrics',
            'sort_order' => 3,
        ],
        [
            'title' => 'Aesthetic & Laser Center',
            'slug' => 'aesthetic-laser-center',
            'description' => 'Reconstructive and aesthetic care delivered by a specialist team.',
            'body' => "The Aesthetic & Laser Center offers reconstructive, aesthetic and laser-based treatments under specialist supervision. Each pathway begins with a consultation so the approach is shaped around your assessment rather than a fixed menu.",
            'image' => '/assets/images/center-aesthetic.jpg',
            'link_url' => '/departments/plastic-aesthetic-laser-surgery',
            'sort_order' => 4,
        ],
        [
            'title' => 'Dental Center',
            'slug' => 'dental-center',
            'description' => 'Prevention, restoration and oral surgery in one specialist unit.',
            'body' => "The Dental Center covers preventive dentistry, restoration and oral surgery. Each visit starts with an assessment so treatment is planned around the condition in front of us, not a fixed menu of procedures.",
            'image' => '/assets/images/center-dental.jpg',
            'link_url' => '/centers-of-excellence/dental-center',
            'sort_order' => 5,
        ],
        [
            'title' => 'Surgical Center',
            'slug' => 'surgical-center',
            'description' => 'Modern theatres and peri-operative care under one roof.',
            'body' => "The Surgical Center brings operating theatres, recovery and peri-operative nursing together. Procedures are scheduled around the assessed need, with the same team following the patient from preparation through to discharge.",
            'image' => '/assets/images/center-room.jpg',
            'link_url' => '/centers-of-excellence/surgical-center',
            'sort_order' => 6,
        ],
    ];

    public const PACKAGES = [
        ['title' => 'Basic Checkup', 'icon' => 'stethoscope', 'is_featured' => false, 'sort_order' => 1],
        ['title' => 'Women Checkup', 'icon' => 'heart-pulse', 'is_featured' => false, 'sort_order' => 2],
        ['title' => 'Family Checkup', 'icon' => 'users', 'is_featured' => true, 'sort_order' => 3],
        ['title' => 'Women Checkup', 'icon' => 'activity', 'is_featured' => false, 'sort_order' => 4],
    ];

    public const PACKAGE_SUMMARY = 'General Physician Consultation, CBC, Blood Sugar, Urine R/E, And ECG.';

    public const PARTNERS = [
        ['name' => 'Astro', 'logo' => '/assets/icons/partner-astro.svg', 'sort_order' => 1],
        ['name' => 'Adobe', 'logo' => '/assets/icons/partner-adobe.svg', 'sort_order' => 2],
        ['name' => 'Apple Pay', 'logo' => '/assets/icons/partner-apple-pay.svg', 'sort_order' => 3],
        ['name' => 'Apptentive', 'logo' => '/assets/icons/partner-apptentive.svg', 'sort_order' => 4],
        ['name' => 'Astro', 'logo' => '/assets/icons/partner-astro-2.svg', 'sort_order' => 5],
    ];

    public const TESTIMONIALS = [
        [
            'patient_name' => 'Anika Rahman',
            'role' => 'Cardiac patient, Dhaka',
            'quote' => "They didn't just look at my scans. They looked at me. In a moment of absolute fear, I found a strange and profound calm in their hands.",
            'photo' => '/assets/images/patient-anika.jpg',
            'sort_order' => 1,
        ],
        [
            'patient_name' => 'David Thompson',
            'role' => 'International patient, UK',
            'quote' => 'Flying in from London, I expected bureaucracy. I found a concierge who handled everything, and a surgeon who drew me a picture of hope.',
            'photo' => '/assets/images/patient-david.jpg',
            'sort_order' => 2,
        ],
        [
            'patient_name' => 'Fatima Begum',
            'role' => 'Neurology patient, Chittagong',
            'quote' => 'The silence of the ICU was the loudest kindness I have ever known. The nurse held my hand before the machine even beeped.',
            'photo' => '/assets/images/patient-anika.jpg',
            'sort_order' => 3,
        ],
        [
            'patient_name' => 'Karim Hossain',
            'role' => 'Father of a patient, Sylhet',
            'quote' => "My daughter walked again. The orthopedics team didn't just fix a bone. They rebuilt a young dancer's dream with titanium and tenderness.",
            'photo' => '/assets/images/patient-david.jpg',
            'sort_order' => 4,
        ],
    ];

    public const STATS = [
        ['value' => '300K+', 'label' => 'Patients treated', 'sort_order' => 1],
        ['value' => '79+', 'label' => 'Specialist doctors', 'sort_order' => 2],
        ['value' => '100+', 'label' => 'Hospital beds', 'sort_order' => 3],
        ['value' => '7+', 'label' => 'Years of practice', 'sort_order' => 4],
    ];

    /** One-off strings that do not warrant a table of their own. */
    public const SETTINGS = [
        'site.name' => 'AMZ Hospital Ltd.',
        'hero.highlight' => 'a steady hand.',
        'stories.highlight' => 'stories',
        'hotline.number' => '10699',
        'map.embed_url' => 'https://maps.google.com/maps?q=AMZ%20Hospital%20Ltd%20Dhaka%20Bangladesh&t=m&z=10&output=embed&iwloc=near',
    ];

    public function run(): void
    {
        $this->seedHeroSlides();
        $this->seedQuickActions();
        $this->seedCentres();
        $this->seedPackages();
        $this->seedPartners();
        $this->seedTestimonials();
        $this->seedStats();
        $this->seedSettings();

        PageContent::forget();
    }

    private function seedHeroSlides(): void
    {
        foreach (self::HERO_SLIDES as $slide) {
            HeroSlide::query()->updateOrCreate(
                ['image' => $slide['image']],
                [...$slide, 'is_active' => true],
            );
        }
    }

    private function seedQuickActions(): void
    {
        foreach (self::QUICK_ACTIONS as $action) {
            QuickAction::query()->updateOrCreate(
                ['label' => $action['label']],
                [...$action, 'is_active' => true],
            );
        }
    }

    private function seedCentres(): void
    {
        // Rows written before the slug column existed have a NULL slug, so
        // matching on slug would not find them and every re-seed would add
        // a duplicate alongside the original. Adopt those instead: the
        // title is what they were keyed on previously.
        foreach (self::CENTRES as $centre) {
            $existing = Centre::query()
                ->whereNull('slug')
                ->where('title', $centre['title'])
                ->first();

            if ($existing) {
                $existing->forceFill([...$centre, 'link_label' => 'Explore Center', 'is_active' => true])->save();

                continue;
            }

            Centre::query()->updateOrCreate(
                ['slug' => $centre['slug']],
                [...$centre, 'link_label' => 'Explore Center', 'is_active' => true],
            );
        }
    }

    private function seedPackages(): void
    {
        foreach (self::PACKAGES as $package) {
            HealthPackage::query()->updateOrCreate(
                ['title' => $package['title'], 'sort_order' => $package['sort_order']],
                [
                    ...$package,
                    'summary' => self::PACKAGE_SUMMARY,
                    'weekly_price' => 2000,
                    'monthly_price' => 2000,
                    'yearly_price' => 2000,
                    'link_url' => '/appointment',
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedPartners(): void
    {
        foreach (self::PARTNERS as $partner) {
            Partner::query()->updateOrCreate(
                ['name' => $partner['name'], 'logo' => $partner['logo']],
                [...$partner, 'is_active' => true],
            );
        }
    }

    private function seedTestimonials(): void
    {
        foreach (self::TESTIMONIALS as $testimonial) {
            Testimonial::query()->updateOrCreate(
                ['patient_name' => $testimonial['patient_name'], 'sort_order' => $testimonial['sort_order']],
                [...$testimonial, 'rating' => 5, 'is_active' => true],
            );
        }
    }

    private function seedStats(): void
    {
        foreach (self::STATS as $stat) {
            SiteStat::query()->updateOrCreate(
                ['label' => $stat['label']],
                [...$stat, 'is_active' => true],
            );
        }
    }

    private function seedSettings(): void
    {
        foreach (self::SETTINGS as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
