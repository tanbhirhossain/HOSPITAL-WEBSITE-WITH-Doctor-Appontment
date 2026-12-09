<?php

namespace Modules\DOCTOR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\PageSection;

/**
 * Editable headings, copy and calls-to-action for the public site.
 *
 * The entries below are the copy the FRONTEND pages currently ship with —
 * moved out of the Vue templates and into the database so an editor can
 * change them from the admin panel without a deploy.
 *
 * Section keys:
 *  - `hero` … `stories`          homepage blocks
 *  - `departments_hero`, `what_brings_you_here`,
 *    `department_search`, `all_departments`
 *                                the department listing page
 *  - `find_doctor`               the find-a-doctor page
 *  - `bottom_cta`                closing band, reused across pages
 *  - `appointments_guide`        /appointments/guide
 *
 * Rows are global (department_id is null). A department can override any
 * key with its own copy from the department edit screen.
 */
class PageSectionSeeder extends Seeder
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public const SECTIONS = [
        [
            'section_key' => 'hero',
            'badge' => null,
            'title' => 'Advanced care, delivered with a steady hand.',
            'subtitle' => null,
            'primary_button_text' => 'Book An Appointment',
            'primary_button_url' => '/appointment',
            'secondary_button_text' => 'Find A Doctor',
            'secondary_button_url' => '/find-doctor',
            'image' => '/assets/images/hero-hospital.jpg',
        ],
        [
            'section_key' => 'departments',
            'badge' => 'Explore care',
            'title' => 'Departments',
            'subtitle' => 'Precision medicine delivered with an unwavering commitment to craft.',
            'primary_button_text' => 'See All',
            'primary_button_url' => '/departments',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'centres',
            'badge' => null,
            'title' => 'Centres of excellence',
            'subtitle' => 'Precision medicine delivered with an unwavering commitment to craft.',
            'primary_button_text' => 'See all Centers',
            'primary_button_url' => '/centers-of-excellence',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'packages',
            'badge' => null,
            'title' => 'Health packages',
            'subtitle' => 'Proactive plans designed for a lifetime of quiet confidence.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'news',
            'badge' => null,
            'title' => 'AMZ News And Media',
            'subtitle' => null,
            'primary_button_text' => 'View All',
            'primary_button_url' => '/news',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'blogs',
            'badge' => null,
            'title' => 'Recent Blogs',
            'subtitle' => null,
            'primary_button_text' => 'View All',
            'primary_button_url' => '/blogs',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'corporate',
            'badge' => null,
            'title' => 'AMZ Corporate Services',
            'subtitle' => 'One-Stop Service Desk: For the convenience of corporate clients, AMZ Hospital Dhaka operates a dedicated One-Stop Service Desk in the hospital atrium. This service desk ensures prompt assistance and streamlined experiences for referral patients, International patients and corporate patients. Our operating hours: 9:00 AM to 5:00 PM (except government holidays). We offer comprehensive healthcare management to address customized needs promptly and efficiently.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'stories',
            'badge' => null,
            'title' => 'Patient stories',
            'subtitle' => 'The quiet truth of recovery, spoken by those who lived it.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'departments_hero',
            'badge' => 'AMZ MEDICAL DEPARTMENTS',
            'title' => 'Find the Right Department for Your Care.',
            'subtitle' => "Explore AMZ Hospital's medical specialties and find the right team for your healthcare needs.",
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => '/assets/images/pages/department-consultation.jpg',
        ],
        [
            'section_key' => 'what_brings_you_here',
            'badge' => null,
            'title' => 'What Brings You Here?',
            'subtitle' => "Start with what you need help with. We'll help you find the appropriate medical specialty.",
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'department_search',
            'badge' => 'START YOUR SEARCH',
            'title' => 'Or Search by Specialty',
            'subtitle' => 'Search by a department, specialty, or doctor name to find your next step.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'all_departments',
            'badge' => 'EXPLORE CARE',
            'title' => 'All Departments',
            'subtitle' => 'Find the care that fits your needs.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'find_doctor',
            'badge' => null,
            'title' => 'Find the Right Doctor for Your Healthcare Journey.',
            'subtitle' => 'Search our consultants by specialty, availability and experience.',
            'primary_button_text' => null,
            'primary_button_url' => null,
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'appointments_guide',
            'badge' => null,
            'title' => 'How to book your appointment',
            'subtitle' => 'Everything you need to know before you visit — what to bring, how to prepare and how to reach us.',
            'primary_button_text' => 'Find A Doctor',
            'primary_button_url' => '/find-doctor',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'urgent_care',
            'badge' => 'URGENT CARE',
            'title' => 'Emergency care that starts the moment you arrive.',
            'subtitle' => 'A 24/7 emergency department with on-site imaging, laboratory and critical care support.',
            'primary_button_text' => 'Emergency Contact',
            'primary_button_url' => 'tel:10699',
            'secondary_button_text' => null,
            'secondary_button_url' => null,
            'image' => null,
        ],
        [
            'section_key' => 'bottom_cta',
            'badge' => 'BOOK A CONSULTATION',
            'title' => 'Speak to a specialist today.',
            'subtitle' => 'Choose a time that suits you — in person or online.',
            'primary_button_text' => 'Book An Appointment',
            'primary_button_url' => '/appointment',
            'secondary_button_text' => 'Find A Doctor',
            'secondary_button_url' => '/find-doctor',
            'image' => null,
        ],
    ];

    public function run(): void
    {
        foreach (self::SECTIONS as $section) {
            PageSection::query()->updateOrCreate(
                // department_id is null: these rows are site-wide copy.
                ['department_id' => null, 'section_key' => $section['section_key']],
                [...$section, 'is_active' => true],
            );
        }
    }
}
