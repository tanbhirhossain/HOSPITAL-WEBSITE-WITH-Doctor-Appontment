<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\FRONTEND\Models\CareUnit;
use Modules\FRONTEND\Models\CriticalCarePage;
use Modules\FRONTEND\Support\CriticalCareUnitPages;
use Modules\FRONTEND\Support\PageContent;

/**
 * Fills `critical_care_pages` and `care_units` from the copy already on
 * the public pages. Safe to re-run: existing rows are left alone.
 */
class CriticalCarePageSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('critical_care_pages') || ! Schema::hasTable('care_units')) {
            return;
        }

        $this->seedListing();
        $this->seedUnits();

        PageContent::forget();
    }

    private function seedListing(): void
    {
        $this->publishHeroPhotos();

        $payload = [
            'hero_tagline' => 'AMZ Critical Care',
            'hero_title' => 'Expert Care When It Matters Most.',
            'hero_description' => 'Five dedicated critical care units under one roof. Each brings specialist doctors, trained nurses and round-the-clock monitoring to patients who need a higher level of care.',
            'hero_image' => '/assets/images/pages/cc-hero-main.jpg',
            'hero_gallery' => [
                '/assets/images/pages/cc-hero-main.jpg',
                '/assets/images/pages/cc-hero-nurse.jpg',
                '/assets/images/pages/cc-hero-station.jpg',
            ],
            'hero_badge_title' => 'AMZ Critical Care',
            'hero_badge_subtitle' => 'Five dedicated units',
            'hero_pills' => [
                'Intensive Care Unit (ICU)',
                'Coronary Care Unit (CCU)',
                'High Dependency Unit (HDU)',
                'Neonatal Intensive Care Unit (NICU)',
                'Post-Operative High Dependency Care Unit (Surgical HDU)',
            ],
            'hero_highlights' => [
                ['icon' => 'phone', 'title' => 'Need Emergency Help?', 'subtitle' => 'Call 10699', 'url' => 'tel:10699'],
                ['icon' => 'users', 'title' => 'Looking for a Specialist?', 'subtitle' => 'Find a Doctor', 'url' => '/find-doctor'],
                ['icon' => 'hospital', 'title' => 'More about Critical Care?', 'subtitle' => 'Explore Units', 'url' => '#units'],
            ],
            'features_tagline' => 'Critical Care at AMZ',
            'features_title' => 'Care Designed Around Every Critical Moment.',
            'features_description' => 'Critical care at AMZ links our emergency department, in-house diagnostics and imaging, operation theatre, cath. lab, blood bank. Here, patients are never far from the life-saving support they need from our experienced Critical Care Teams.',
            'feature_cards' => array_map(
                fn (array $row): array => ['number' => $row[0], 'title' => $row[1], 'description' => $row[2]],
                CriticalCareContentSeeder::MOMENTS,
            ),
            'units_tagline' => 'Know Your Options',
            'units_title' => 'Different Needs. Different Levels of Care.',
            'units_description' => 'AMZ runs five specialized units, each built around one kind of critical need, from life support for adults to intensive care for newborns.',
            'journey_tagline' => 'A Clearer Way Forward',
            'journey_title' => 'From Assessment to Recovery.',
            'journey_description' => 'Knowing the journey can make a difficult time easier to face.',
            'journey_steps' => array_map(
                fn (array $row): array => ['step' => $row[0], 'title' => $row[1], 'description' => $row[2]],
                CriticalCareContentSeeder::STEPS,
            ),
            'emergency_banner_title' => 'Need Immediate Medical Help?',
            'emergency_banner_phone' => '10699',
            'footer_cta_title' => 'Life-saving Care. Right Place at the Right Time.',
            'footer_cta_description' => 'Explore our critical care units, or talk to our team directly about admission and next steps.',
            'footer_cta_primary_btn_text' => 'Contact AMZ',
            'footer_cta_primary_btn_link' => 'tel:10699',
        ];

        if (! Schema::hasColumn('critical_care_pages', 'hero_gallery')) {
            unset($payload['hero_gallery']);
        }

        $page = CriticalCarePage::query()->first();
        if ($page) {
            $page->fill($payload)->save();

            return;
        }

        CriticalCarePage::query()->create($payload);
    }

    private function publishHeroPhotos(): void
    {
        $dir = public_path('assets/images/pages');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach (['cc-hero-main.jpg', 'cc-hero-nurse.jpg', 'cc-hero-station.jpg'] as $file) {
            $from = __DIR__.'/Data/critical-care/'.$file;
            $to = $dir.DIRECTORY_SEPARATOR.$file;
            if (is_file($from) && ! is_file($to)) {
                copy($from, $to);
            }
        }
    }

    private function seedUnits(): void
    {
        $nsu = CareUnit::query()->where('slug', 'nsu')->first();
        if ($nsu && ! CareUnit::query()->where('slug', 'nicu')->exists()) {
            $nsu->slug = 'nicu';
            $nsu->save();
        }

        foreach (CriticalCareContentSeeder::LEVELS as $index => $level) {
            [$number, $title, $slug, $lead, $body, $actionText, $actionUrl, $image] = $level;
            unset($number, $actionText, $actionUrl);

            $meta = CriticalCareUnitPages::meta($slug);
            $understanding = is_array($meta['understanding'] ?? null) ? $meta['understanding'] : [];
            $environment = is_array($meta['environment'] ?? null) ? $meta['environment'] : [];
            $journey = is_array($meta['journey'] ?? null) ? $meta['journey'] : [];
            $team = is_array($meta['team'] ?? null) ? $meta['team'] : [];
            $family = is_array($meta['family'] ?? null) ? $meta['family'] : [];
            $cta = is_array($meta['cta'] ?? null) ? $meta['cta'] : [];
            $overlay = is_array($meta['overlay'] ?? null) ? $meta['overlay'] : [];

            $highlights = [];
            foreach (is_array($environment['points'] ?? null) ? $environment['points'] : [] as $point) {
                $highlights[] = [
                    'title' => $point['title'] ?? '',
                    'description' => $point['body'] ?? '',
                    'icon' => $point['icon'] ?? 'activity',
                ];
            }
            if ($highlights === []) {
                foreach (is_array($overlay['checks'] ?? null) ? $overlay['checks'] : [] as $check) {
                    $highlights[] = $check;
                }
            }

            $roles = [];
            foreach (is_array($team['roles'] ?? null) ? $team['roles'] : [] as $role) {
                $roles[] = ['role' => $role, 'description' => ''];
            }
            foreach (is_array($team['cards'] ?? null) ? $team['cards'] : [] as $card) {
                $roles[] = [
                    'role' => $card['title'] ?? '',
                    'description' => $card['lead'] ?? '',
                    'initials' => $card['initials'] ?? 'AMZ',
                    'action' => $card['action'] ?? '',
                    'url' => $card['url'] ?? '',
                ];
            }

            $understandingParas = is_array($understanding['paragraphs'] ?? null) ? $understanding['paragraphs'] : [];
            $overviewParts = [];
            if (filled($understanding['headline'] ?? null)) {
                $overviewParts[] = $understanding['headline'];
            }
            foreach ($understandingParas as $paragraph) {
                if (filled($paragraph)) {
                    $overviewParts[] = $paragraph;
                }
            }

            CareUnit::query()->updateOrCreate(['slug' => $slug], [
                'title' => $title,
                'short_description' => $body,
                'card_image' => $image,
                'hero_title' => $meta['hero_title'] ?? $lead,
                'hero_description' => $meta['hero_lead'] ?? $body,
                'hero_image' => $image,
                'hero_badge_title' => $overlay['kicker'] ?? $lead,
                'hero_badge_subtitle' => $overlay['title'] ?? '',
                'hero_pills' => $meta['pills'] ?? [],
                'overview_tagline' => $understanding['kicker'] ?? '',
                'overview_quote' => $understanding['title'] ?? '',
                'overview_content' => implode("\n\n", $overviewParts),
                'overview_banner_image' => $environment['image'] ?? $image,
                'overview_banner_title' => $environment['caption'] ?? '',
                'overview_highlights' => $highlights,
                'feature_cards' => $meta['features'] ?? [],
                'process_tagline' => $journey['kicker'] ?? '',
                'process_title' => $journey['title'] ?? '',
                'process_steps' => array_map(fn (array $step): array => [
                    'step' => $step['number'] ?? '',
                    'title' => $step['title'] ?? '',
                    'description' => $step['body'] ?? '',
                    'icon' => $step['icon'] ?? 'activity',
                ], is_array($journey['steps'] ?? null) ? $journey['steps'] : []),
                'team_section_title' => $team['title'] ?? '',
                'team_badge_text' => $team['kicker'] ?? '',
                'team_roles' => $roles,
                'gallery' => array_map(fn (array $item): array => [
                    'image' => $item['image'] ?? '',
                    'alt' => $item['label'] ?? '',
                    'featured' => (bool) ($item['featured'] ?? false),
                ], is_array($meta['gallery'] ?? null) ? $meta['gallery'] : []),
                'assistance_title' => $family['title'] ?? '',
                'assistance_image' => $family['image'] ?? '',
                'assistances' => array_map(fn (array $item): array => [
                    'title' => $item['title'] ?? '',
                    'description' => $item['body'] ?? '',
                ], is_array($family['items'] ?? null) ? $family['items'] : []),
                'faq_title' => $meta['faq_title'] ?? ('Common Questions About '.$title),
                'faqs' => array_map(fn (array $item): array => [
                    'question' => $item['title'] ?? '',
                    'answer' => $item['body'] ?? '',
                ], is_array($meta['faqs'] ?? null) ? $meta['faqs'] : []),
                'cta_title' => $cta['title'] ?? '',
                'cta_description' => $cta['lead'] ?? '',
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
