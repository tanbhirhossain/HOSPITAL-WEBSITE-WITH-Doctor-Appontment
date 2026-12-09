<?php

namespace Modules\FRONTEND\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DOCTOR\Models\PageSection;
use Modules\FRONTEND\Support\PageContent;

/**
 * Chrome copy for About, Centres and Critical Care — the text that used
 * to live in the Vue files. Cards that already have their own tables
 * (centres, critical-care units, doctors) are not duplicated here.
 *
 * Safe to re-run: keyed on department_id + section_key.
 */
class PageCopySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->sections() as $section) {
            $key = $section['section_key'];
            unset($section['section_key']);

            PageSection::query()->updateOrCreate(
                ['department_id' => null, 'section_key' => $key],
                [...$section, 'is_active' => true],
            );
        }

        PageContent::forget();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sections(): array
    {
        return array_merge(
            $this->about(),
            $this->centres(),
            $this->centresSingle(),
            $this->critical(),
            $this->criticalSingle(),
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function about(): array
    {
        return [
            $this->row('about.hero', [
                'title' => 'About AMZ Hospital',
                'subtitle' => 'A calm, premium healthcare experience built around trust, clinical excellence, and human-centered care.',
                'bn' => [
                    'title' => 'এএমজেড হাসপাতাল সম্পর্কে',
                    'subtitle' => 'বিশ্বাস, ক্লিনিক্যাল শ্রেষ্ঠত্ব এবং মানুষকে কেন্দ্র করে গড়ে ওঠা একটি শান্ত, প্রিমিয়াম স্বাস্থ্যসেবা অভিজ্ঞতা।',
                ],
            ]),
            $this->row('about.mission', [
                'badge' => 'Mission & Vision',
                'title' => 'Guiding principles that shape every patient journey',
                'items' => [
                    ['icon' => 'target', 'title' => 'Our Mission', 'body' => "Provide compassionate, accessible, and high-quality healthcare centered around every patient's needs."],
                    ['icon' => 'eye', 'title' => 'Our Vision', 'body' => 'Build a trusted healthcare institution recognized for clinical excellence, innovation, technology, and human-centered care.'],
                ],
                'bn' => [
                    'badge' => 'মিশন ও ভিশন',
                    'title' => 'প্রতিটি রোগীর যাত্রাকে রূপ দেয় এমন নীতি',
                    'payload' => ['items' => [
                        ['icon' => 'target', 'title' => 'আমাদের মিশন', 'body' => 'প্রতিটি রোগীর প্রয়োজনকে কেন্দ্র করে সহানুভূতিশীল, সহজলভ্য এবং উচ্চমানের স্বাস্থ্যসেবা প্রদান।'],
                        ['icon' => 'eye', 'title' => 'আমাদের ভিশন', 'body' => 'ক্লিনিক্যাল শ্রেষ্ঠত্ব, উদ্ভাবন, প্রযুক্তি এবং মানবিক সেবার জন্য স্বীকৃত একটি বিশ্বস্ত প্রতিষ্ঠান গড়ে তোলা।'],
                    ]],
                ],
            ]),
            $this->row('about.values', [
                'badge' => 'Our values',
                'title' => 'What We Stand For',
                'items' => [
                    ['icon' => 'heart', 'title' => 'Patient First', 'body' => "Every decision begins with the patient's comfort, safety, and dignity."],
                    ['icon' => 'sparkles', 'title' => 'Clinical Excellence', 'body' => 'We uphold rigorous standards in diagnosis, treatment, and care delivery.'],
                    ['icon' => 'hand-heart', 'title' => 'Compassion', 'body' => 'We care with empathy, respect, and a deeply human touch.'],
                    ['icon' => 'shield', 'title' => 'Integrity', 'body' => 'We act transparently, ethically, and responsibly in every interaction.'],
                    ['icon' => 'bolt', 'title' => 'Innovation', 'body' => 'We embrace modern tools and ideas to improve outcomes and experience.'],
                    ['icon' => 'users', 'title' => 'Teamwork', 'body' => 'Our teams collaborate seamlessly to deliver coordinated care.'],
                ],
                'bn' => [
                    'badge' => 'আমাদের মূল্যবোধ',
                    'title' => 'আমরা কীসের পক্ষে দাঁড়াই',
                    'payload' => ['items' => [
                        ['icon' => 'heart', 'title' => 'রোগীই প্রথম', 'body' => 'প্রতিটি সিদ্ধান্ত শুরু হয় রোগীর আরাম, নিরাপত্তা ও মর্যাদা দিয়ে।'],
                        ['icon' => 'sparkles', 'title' => 'ক্লিনিক্যাল শ্রেষ্ঠত্ব', 'body' => 'রোগ নির্ণয়, চিকিৎসা ও সেবায় আমরা কঠোর মান বজায় রাখি।'],
                        ['icon' => 'hand-heart', 'title' => 'সহানুভূতি', 'body' => 'আমরা সহমর্মিতা, সম্মান ও মানবিক স্পর্শে সেবা দিই।'],
                        ['icon' => 'shield', 'title' => 'সততা', 'body' => 'প্রতিটি যোগাযোগে আমরা স্বচ্ছ, নৈতিক ও দায়িত্বশীল।'],
                        ['icon' => 'bolt', 'title' => 'উদ্ভাবন', 'body' => 'ফলাফল ও অভিজ্ঞতা উন্নত করতে আধুনিক সরঞ্জাম ও ধারণা গ্রহণ করি।'],
                        ['icon' => 'users', 'title' => 'দলগত কাজ', 'body' => 'সমন্বিত সেবার জন্য আমাদের দল একসাথে কাজ করে।'],
                    ]],
                ],
            ]),
            $this->row('about.why', [
                'badge' => 'Why AMZ',
                'title' => 'Why Patients Choose AMZ',
                'items' => [
                    ['icon' => 'users', 'title' => 'Experienced Specialists', 'body' => 'Patients are guided by skilled clinicians with broad expertise across key specialties.'],
                    ['icon' => 'scan', 'title' => 'Advanced Medical Technology', 'body' => 'Modern systems support accurate diagnosis, efficient workflows, and safer care.'],
                    ['icon' => 'heart', 'title' => 'Patient-Centered Care', 'body' => 'Care plans are shaped around individual needs, preferences, and comfort.'],
                    ['icon' => 'hospital', 'title' => 'Modern Facilities', 'body' => 'Comfortable, well-designed spaces support a calm and reassuring experience.'],
                    ['icon' => 'activity', 'title' => 'Emergency Support', 'body' => 'Responsive emergency care is available when urgent attention is needed.'],
                    ['icon' => 'layers', 'title' => 'Comprehensive Healthcare', 'body' => 'From consultation to follow-up, patients receive coordinated support throughout care.'],
                ],
                'bn' => [
                    'badge' => 'কেন এএমজেড',
                    'title' => 'রোগীরা কেন এএমজেড বেছে নেন',
                ],
            ]),
            $this->row('about.chairman', [
                'badge' => 'Message from the Chairman',
                'title' => 'Where Clinical Excellence Meets Medical Ethics',
                'subtitle' => '“Since our inception, AMZ Hospital Ltd. has been guided by a singular, foundational vision: to bridge healthcare gaps and establish an institution where clinical excellence meets unwavering medical ethics.”',
                'image' => '/assets/images/pages/chairman.png',
                'items' => [
                    ['body' => 'As the Chairman, my focus is to ensure that our hospital remains a sanctuary of trust, safety, and superior clinical governance. We do not measure our success merely by numbers, but by the lives we restore — and by the confidence families place in our care, every day.'],
                ],
                'bn' => [
                    'badge' => 'চেয়ারম্যানের বাণী',
                    'title' => 'যেখানে ক্লিনিক্যাল শ্রেষ্ঠত্ব মিলিত হয় চিকিৎসা নীতির সঙ্গে',
                ],
            ]),
            $this->row('about.md', [
                'badge' => 'Message from the Managing Director',
                'title' => 'A Commitment to Better Care',
                'image' => '/assets/images/pages/managing-director.png',
                'items' => [
                    ['body' => 'AMZ Hospital was built with a simple belief: healthcare should feel human, clear, and reassuring at every step.'],
                    ['body' => 'Our approach centers on listening first, then delivering care with clinical precision, thoughtful communication, and respect for each patient’s needs.'],
                    ['body' => 'As we continue to grow, we remain focused on creating a better healthcare experience through modern facilities, dedicated teams, and a service culture grounded in compassion.'],
                    ['body' => 'We are committed to supporting a healthier future for Bangladesh by making trusted care more accessible, more coordinated, and more patient-friendly.'],
                ],
                'bn' => [
                    'badge' => 'ব্যবস্থাপনা পরিচালকের বাণী',
                    'title' => 'উন্নত সেবার প্রতিশ্রুতি',
                ],
            ]),
            $this->row('about.ceo', [
                'badge' => 'Message from the CEO',
                'title' => 'Healthcare Designed Around People.',
                'subtitle' => 'AMZ Hospital Ltd. is a modern, patient-centered healthcare institution committed to delivering compassionate care, clinical expertise, advanced technology, and a healthcare experience built around you and your family.',
                'image' => '/assets/images/pages/ceo.png',
                'bn' => [
                    'badge' => 'সিইও-এর বাণী',
                    'title' => 'মানুষকে ঘিরে গড়া স্বাস্থ্যসেবা।',
                ],
            ]),
            $this->row('about.facilities', [
                'badge' => 'Our facilities',
                'title' => 'A Healing Environment Built for You',
                'items' => [
                    ['title' => 'Hospital Exterior', 'image' => '/assets/images/pages/facility-exterior.jpg'],
                    ['title' => 'Reception', 'image' => '/assets/images/pages/facility-reception.jpg'],
                    ['title' => 'Consultation Rooms', 'image' => '/assets/images/pages/facility-consultation.jpg'],
                    ['title' => 'Operation Theatre', 'image' => '/assets/images/pages/facility-theatre.jpg'],
                    ['title' => 'ICU', 'image' => '/assets/images/pages/facility-icu.jpg'],
                    ['title' => 'Patient Rooms', 'image' => '/assets/images/pages/facility-room.jpg'],
                    ['title' => 'Diagnostic Facilities', 'image' => '/assets/images/pages/facility-lab.jpg'],
                ],
                'bn' => [
                    'badge' => 'আমাদের সুবিধাসমূহ',
                    'title' => 'আপনার জন্য গড়া একটি আরোগ্যকর পরিবেশ',
                ],
            ]),
            $this->row('about.trust', [
                'badge' => 'Trust & Quality',
                'title' => 'Our Commitment to Standards',
                'items' => [
                    ['icon' => 'file-check', 'title' => 'Accreditations', 'body' => 'Recognized standards that reflect our commitment to safe, reliable hospital care.'],
                    ['icon' => 'clipboard-check', 'title' => 'Certifications', 'body' => 'Verified processes and clinical practices that support consistent quality across services.'],
                    ['icon' => 'users', 'title' => 'Medical Expertise', 'body' => 'Experienced clinicians and multidisciplinary teams working together for patient-centered care.'],
                    ['icon' => 'scan', 'title' => 'Advanced Technology', 'body' => 'Modern diagnostic and treatment capabilities supporting precise, efficient care delivery.'],
                    ['icon' => 'heart', 'title' => 'Patient Experience', 'body' => 'A calm, supportive environment designed to make every step of care feel clear and reassuring.'],
                ],
                'bn' => [
                    'badge' => 'বিশ্বাস ও মান',
                    'title' => 'মানদণ্ডে আমাদের অঙ্গীকার',
                ],
            ]),
            $this->row('about.cta', [
                'title' => 'Your Health Deserves Thoughtful Care.',
                'subtitle' => 'Discover trusted medical care designed around you and your family.',
                'primary_button_text' => 'Book Appointment',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Find a Doctor',
                'secondary_button_url' => '/find-doctor',
                'bn' => [
                    'title' => 'আপনার স্বাস্থ্যের জন্য প্রয়োজন সচেতন সেবা।',
                    'subtitle' => 'আপনি ও আপনার পরিবারকে ঘিরে গড়া বিশ্বস্ত চিকিৎসা সেবা আবিষ্কার করুন।',
                    'primary_button_text' => 'অ্যাপয়েন্টমেন্ট বুক করুন',
                    'secondary_button_text' => 'ডাক্তার খুঁজুন',
                ],
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function centres(): array
    {
        return [
            $this->row('centres.hero', [
                'badge' => 'AMZ Centers of Excellence',
                'title' => 'Focused Expertise. Exceptional Care.',
                'subtitle' => 'Discover specialized healthcare centers bringing together experienced specialists, advanced capabilities, and coordinated patient care.',
                'image' => '/assets/images/pages/facility-theatre.jpg',
                'items' => [
                    ['icon' => 'shield', 'title' => 'Focused expertise'],
                    ['icon' => 'users', 'title' => 'Coordinated teams'],
                    ['icon' => 'heart', 'title' => 'Patient-first care'],
                ],
                'payload' => [
                    'overlay_kicker' => 'A coordinated care experience',
                    'overlay_body' => 'A dedicated center connects expertise, services and specialists around a focused patient need.',
                ],
                'bn' => [
                    'badge' => 'এএমজেড সেন্টারস অব এক্সিলেন্স',
                    'title' => 'কেন্দ্রীভূত দক্ষতা। ব্যতিক্রমী সেবা।',
                    'subtitle' => 'অভিজ্ঞ বিশেষজ্ঞ, আধুনিক সক্ষমতা এবং সমন্বিত রোগীসেবা একসাথে নিয়ে আসা বিশেষায়িত কেন্দ্রগুলো আবিষ্কার করুন।',
                ],
            ]),
            $this->row('centres.difference', [
                'badge' => 'A clearer care model',
                'title' => 'What Makes a Center of Excellence Different?',
                'subtitle' => 'A Center of Excellence brings focused expertise and coordinated care together around a specific area of healthcare.',
                'items' => [
                    ['icon' => 'target', 'title' => 'Focused Expertise', 'body' => 'Care is organized around a specific area of need, not a general directory.'],
                    ['icon' => 'users', 'title' => 'Specialist Team', 'body' => 'Relevant specialists work together around your care journey.'],
                    ['icon' => 'sparkles', 'title' => 'Advanced Care', 'body' => 'Specialized services and capabilities designed around a focused area of care.'],
                    ['icon' => 'layers', 'title' => 'Coordinated Journey', 'body' => 'Your next step is easier to understand because care is connected.'],
                ],
                'bn' => [
                    'badge' => 'আরও স্পষ্ট সেবার ধরন',
                    'title' => 'সেন্টার অব এক্সিলেন্স কেন আলাদা?',
                ],
            ]),
            $this->row('centres.explore', [
                'badge' => 'Focused expertise',
                'title' => 'Explore Our Centers of Excellence',
                'subtitle' => 'Find specialized care designed around specific healthcare needs.',
                'primary_button_text' => 'View all centers',
                'bn' => [
                    'badge' => 'কেন্দ্রীভূত দক্ষতা',
                    'title' => 'আমাদের সেন্টারস অব এক্সিলেন্স দেখুন',
                    'primary_button_text' => 'সব কেন্দ্র দেখুন',
                ],
            ]),
            $this->row('centres.needs', [
                'badge' => 'Start with your need',
                'title' => 'Looking for Specialized Care?',
                'subtitle' => 'Start with what you need help with.',
                'bn' => [
                    'badge' => 'আপনার প্রয়োজন দিয়ে শুরু করুন',
                    'title' => 'বিশেষায়িত সেবা খুঁজছেন?',
                    'subtitle' => 'যে বিষয়ে সাহায্য চান, সেখান থেকে শুরু করুন।',
                ],
            ]),
            $this->row('centres.spotlight', [
                'badge' => 'Featured center',
                'items' => [
                    ['icon' => 'users', 'title' => 'Specialist Expertise'],
                    ['icon' => 'activity', 'title' => 'Advanced Procedures'],
                    ['icon' => 'heart', 'title' => 'Patient-Centered Care'],
                ],
                'bn' => ['badge' => 'বিশেষ কেন্দ্র'],
            ]),
            $this->row('centres.journey', [
                'badge' => 'More than a department',
                'title' => 'Expertise, Connected Around You.',
                'subtitle' => 'A Center of Excellence brings the right capabilities together around one focused patient journey.',
                'items' => [
                    ['icon' => 'users', 'title' => 'Specialists'],
                    ['icon' => 'activity', 'title' => 'Diagnostics'],
                    ['icon' => 'heart-pulse', 'title' => 'Treatment'],
                    ['icon' => 'refresh', 'title' => 'Follow-up'],
                ],
                'payload' => ['footnote' => 'One Coordinated Care Experience'],
                'bn' => [
                    'badge' => 'বিভাগের চেয়ে বেশি',
                    'title' => 'দক্ষতা, আপনাকে ঘিরে সংযুক্ত।',
                ],
            ]),
            $this->row('centres.specialists', [
                'badge' => 'Human expertise',
                'title' => 'Meet the Specialists',
                'subtitle' => 'Explore specialists working within our Centers of Excellence.',
                'primary_button_text' => 'View All Specialists',
                'primary_button_url' => '/find-doctor',
                'bn' => [
                    'badge' => 'মানবিক দক্ষতা',
                    'title' => 'বিশেষজ্ঞদের সঙ্গে পরিচিত হোন',
                    'primary_button_text' => 'সব বিশেষজ্ঞ দেখুন',
                ],
            ]),
            $this->row('centres.services', [
                'badge' => 'Specialized support',
                'title' => 'Specialized Care & Services',
                'subtitle' => 'Published services available through the featured Center.',
                'bn' => [
                    'badge' => 'বিশেষায়িত সহায়তা',
                    'title' => 'বিশেষায়িত সেবা ও সার্ভিস',
                ],
            ]),
            $this->row('centres.path', [
                'badge' => 'Your next step',
                'title' => 'Your Journey With AMZ',
                'items' => [
                    ['number' => '01', 'title' => 'Explore Your Care', 'body' => 'Understand the Center and the care it brings together.'],
                    ['number' => '02', 'title' => 'Choose a Specialist', 'body' => 'Find a relevant specialist profile.'],
                    ['number' => '03', 'title' => 'Book an Appointment', 'body' => 'Connect with the right appointment path.'],
                    ['number' => '04', 'title' => 'Receive Personalized Care', 'body' => 'Discuss your needs with your care team.'],
                    ['number' => '05', 'title' => 'Follow-up & Recovery', 'body' => 'Continue with the next step in your journey.'],
                ],
                'bn' => [
                    'badge' => 'আপনার পরবর্তী ধাপ',
                    'title' => 'এএমজেড-এর সঙ্গে আপনার যাত্রা',
                ],
            ]),
            $this->row('centres.faq', [
                'badge' => 'Helpful answers',
                'title' => 'Frequently Asked Questions',
                'items' => [
                    ['title' => 'What is a Center of Excellence?', 'body' => 'A Center of Excellence brings focused expertise, specialist teams and coordinated care together around a specific area of healthcare.'],
                    ['title' => 'How is it different from a Department?', 'body' => 'Departments organise clinical specialties. A Center of Excellence connects specialists, services and follow-up around one focused patient journey.'],
                    ['title' => 'Which specialists work within the Center?', 'body' => 'Use Find a Doctor to explore specialists associated with our centres.'],
                    ['title' => 'What services are available?', 'body' => 'Open a centre page to see the services published for that area of care.'],
                    ['title' => 'How do I book an appointment?', 'body' => 'Choose a specialist profile and continue through the booking journey, or call the hospital hotline for support.'],
                    ['title' => 'Where is the Center located?', 'body' => 'Care is delivered at AMZ Hospital Ltd., Dhaka, Bangladesh.'],
                ],
                'bn' => [
                    'badge' => 'সহায়ক উত্তর',
                    'title' => 'সচরাচর জিজ্ঞাসা',
                ],
            ]),
            $this->row('centres.urgent', [
                'badge' => 'Urgent care',
                'title' => 'Need Urgent Medical Care?',
                'subtitle' => "For emergencies, contact AMZ Hospital's emergency service immediately.",
                'primary_button_text' => 'Call Emergency',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Get Directions',
                'secondary_button_url' => 'https://maps.google.com/?q=AMZ+Hospital+Dhaka',
                'bn' => [
                    'badge' => 'জরুরি সেবা',
                    'title' => 'জরুরি চিকিৎসা প্রয়োজন?',
                    'primary_button_text' => 'জরুরি কল করুন',
                    'secondary_button_text' => 'দিকনির্দেশনা',
                ],
            ]),
            $this->row('centres.cta', [
                'badge' => 'Your next step',
                'title' => 'Ready to Find the Right Care?',
                'subtitle' => 'Connect with an AMZ specialist and take the next step with confidence.',
                'primary_button_text' => 'Explore Centers',
                'primary_button_url' => '#centers',
                'secondary_button_text' => 'Book Appointment',
                'secondary_button_url' => '/appointments/book',
                'bn' => [
                    'badge' => 'আপনার পরবর্তী ধাপ',
                    'title' => 'সঠিক সেবা খুঁজে নিতে প্রস্তুত?',
                    'primary_button_text' => 'কেন্দ্রগুলো দেখুন',
                    'secondary_button_text' => 'অ্যাপয়েন্টমেন্ট বুক করুন',
                ],
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function centresSingle(): array
    {
        return [
            $this->row('centres_single.hero', [
                'badge' => 'Center of Excellence',
                'items' => [
                    ['icon' => 'target', 'title' => 'Specialized Expertise'],
                    ['icon' => 'users', 'title' => 'Experienced Specialists'],
                    ['icon' => 'heart', 'title' => 'Coordinated Care'],
                ],
                'payload' => [
                    'overlay_kicker' => 'Specialized care',
                    'overlay_items' => ['Consultation', 'Treatment', 'Follow-up'],
                ],
                'bn' => ['badge' => 'সেন্টার অব এক্সিলেন্স'],
            ]),
            $this->row('centres_single.identity', [
                'badge' => 'Center identity',
                'title' => 'Specialized Expertise, Connected Around You.',
                'subtitle' => 'A Center of Excellence brings focused specialists, services and supporting capabilities together around a specific area of care.',
                'items' => [
                    ['icon' => 'target', 'title' => 'Focused Expertise', 'body' => 'Care organized around a defined area of patient need.'],
                    ['icon' => 'users', 'title' => 'Specialist Team', 'body' => 'Relevant specialists work together across the care journey.'],
                    ['icon' => 'sparkles', 'title' => 'Advanced Care', 'body' => 'Specialized services and capabilities brought connected care.'],
                    ['icon' => 'layers', 'title' => 'Coordinated Journey', 'body' => 'Your next step is easier to understand and navigate.'],
                ],
                'bn' => [
                    'badge' => 'কেন্দ্রের পরিচয়',
                    'title' => 'বিশেষায়িত দক্ষতা, আপনাকে ঘিরে সংযুক্ত।',
                ],
            ]),
            $this->row('centres_single.needs', [
                'badge' => 'Patient need',
                'title' => 'Is This Center Right for You?',
                'subtitle' => 'Explore the types of healthcare needs this Center is designed to support.',
                'bn' => [
                    'badge' => 'রোগীর প্রয়োজন',
                    'title' => 'এই কেন্দ্রটি কি আপনার জন্য সঠিক?',
                ],
            ]),
            $this->row('centres_single.about', [
                'badge' => 'Center overview',
                'title' => 'About the Center',
                'bn' => ['badge' => 'কেন্দ্রের সংক্ষিপ্ত পরিচিতি', 'title' => 'কেন্দ্র সম্পর্কে'],
            ]),
            $this->row('centres_single.related', [
                'badge' => 'Patient-first discovery',
                'title' => 'Looking for Specialized Care?',
                'subtitle' => 'Start with what you need help with.',
                'bn' => [
                    'badge' => 'রোগীকেন্দ্রিক খোঁজ',
                    'title' => 'বিশেষায়িত সেবা খুঁজছেন?',
                ],
            ]),
            $this->row('centres_single.specialists', [
                'badge' => 'Human expertise',
                'title' => 'Meet the Specialists Behind the Center',
                'subtitle' => 'Explore specialists associated with this Center.',
                'bn' => [
                    'badge' => 'মানবিক দক্ষতা',
                    'title' => 'কেন্দ্রের বিশেষজ্ঞদের সঙ্গে পরিচিত হোন',
                ],
            ]),
            $this->row('centres_single.faq', [
                'badge' => 'Helpful answers',
                'title' => 'Frequently Asked Questions',
                'items' => [
                    ['title' => 'What does this Center specialize in?', 'body' => 'This Center brings focused expertise, specialized services and coordinated patient support together around each person\'s care needs.'],
                    ['title' => 'Which specialists work here?', 'body' => 'Use Find a Doctor to explore specialists associated with this Center.'],
                    ['title' => 'What services are available?', 'body' => 'A specialist can help you understand which services are appropriate for your next step.'],
                    ['title' => 'How can I book an appointment?', 'body' => 'Choose a specialist profile and continue through the booking journey, or call the hospital hotline for support.'],
                    ['title' => 'Where is the Center located?', 'body' => 'Care is delivered at AMZ Hospital Ltd., Dhaka, Bangladesh.'],
                ],
                'bn' => ['badge' => 'সহায়ক উত্তর', 'title' => 'সচরাচর জিজ্ঞাসা'],
            ]),
            $this->row('centres_single.cta', [
                'badge' => 'Your next step',
                'title' => 'Specialized Care, Designed Around You.',
                'subtitle' => 'Connect with the right specialist and take the next step in your care.',
                'primary_button_text' => 'Book Appointment',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Meet Specialists',
                'secondary_button_url' => '#specialists',
                'bn' => [
                    'title' => 'বিশেষায়িত সেবা, আপনাকে ঘিরে।',
                    'primary_button_text' => 'অ্যাপয়েন্টমেন্ট বুক করুন',
                    'secondary_button_text' => 'বিশেষজ্ঞদের সাথে দেখা করুন',
                ],
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function critical(): array
    {
        return [
            $this->row('critical.hero', [
                'badge' => 'Critical Care',
                'title' => "Expert Care\nWhen It\nMatters Most.",
                'subtitle' => 'Specialized critical care designed for patients who need close monitoring, coordinated medical attention and advanced clinical support.',
                'image' => '/assets/images/pages/critical-hero.jpg',
                'items' => [],
                'payload' => [
                    'overlay_kicker' => 'Critical Care',
                    'overlay_title' => 'Specialized Clinical Support',
                    'overlay_lead' => 'Coordinated Patient Care',
                    'overlay_checks' => ['Specialist Team', 'Continuous Monitoring', 'Coordinated Care'],
                ],
                'bn' => [
                    'badge' => 'ক্রিটিক্যাল কেয়ার',
                    'title' => "বিশেষজ্ঞ সেবা\nযখন সবচেয়ে\nদরকার।",
                    'subtitle' => 'যাদের নিবিড় পর্যবেক্ষণ, সমন্বিত চিকিৎসা মনোযোগ এবং উন্নত ক্লিনিক্যাল সহায়তা প্রয়োজন, তাদের জন্য বিশেষায়িত ক্রিটিক্যাল কেয়ার।',
                ],
            ]),
            $this->row('critical.quick', [
                'items' => [
                    ['icon' => 'phone', 'title' => 'Need Emergency Help?', 'body' => 'Emergency', 'url' => 'tel:10699'],
                    ['icon' => 'users', 'title' => 'Looking for a Specialist?', 'body' => 'Find a Doctor', 'url' => '/find-doctor'],
                    ['icon' => 'hospital', 'title' => 'Want to Understand Critical Care?', 'body' => 'Explore Services', 'url' => '#care-options'],
                ],
                'bn' => [
                    'payload' => ['items' => [
                        ['icon' => 'phone', 'title' => 'জরুরি সাহায্য প্রয়োজন?', 'body' => 'জরুরি', 'url' => 'tel:10699'],
                        ['icon' => 'users', 'title' => 'বিশেষজ্ঞ খুঁজছেন?', 'body' => 'ডাক্তার খুঁজুন', 'url' => '/find-doctor'],
                        ['icon' => 'hospital', 'title' => 'ক্রিটিক্যাল কেয়ার বুঝতে চান?', 'body' => 'সেবা দেখুন', 'url' => '#care-options'],
                    ]],
                ],
            ]),
            $this->row('critical.moments', [
                'badge' => 'Critical Care at AMZ',
                'title' => 'Care Designed Around Every Critical Moment.',
                'subtitle' => 'Critical care brings together specialized medical teams, continuous observation and coordinated support for patients who require a higher level of medical attention.',
                'payload' => ['note' => "The appropriate level of care is determined by the treating medical team based on the patient's condition."],
                'bn' => [
                    'badge' => 'এএমজেড-এ ক্রিটিক্যাল কেয়ার',
                    'title' => 'প্রতিটি সংকটময় মুহূর্তকে ঘিরে গড়া সেবা।',
                ],
            ]),
            $this->row('critical.levels', [
                'badge' => 'Understand Your Options',
                'title' => "Different Needs.\nDifferent Levels of Care.",
                'subtitle' => 'AMZ provides different levels of specialized care designed around the needs of critically ill and recovering patients.',
                'bn' => [
                    'badge' => 'আপনার বিকল্পগুলো বুঝুন',
                    'title' => "আলাদা প্রয়োজন।\nআলাদা স্তরের সেবা।",
                ],
            ]),
            $this->row('critical.journey', [
                'badge' => 'A Clearer Way Forward',
                'title' => 'From Assessment to Recovery.',
                'subtitle' => 'Understanding the journey can make a difficult situation easier to navigate.',
                'bn' => [
                    'badge' => 'আরও স্পষ্ট পথ',
                    'title' => 'মূল্যায়ন থেকে আরোগ্য পর্যন্ত।',
                ],
            ]),
            $this->row('critical.emergency', [
                'badge' => 'Immediate Assistance',
                'title' => 'Need Immediate Medical Help?',
                'subtitle' => "If this is an emergency, contact AMZ Hospital's emergency service immediately.",
                'primary_button_text' => 'Call Emergency',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Get Directions',
                'secondary_button_url' => 'https://maps.google.com/?q=AMZ+Hospital+Dhaka',
                'bn' => [
                    'badge' => 'তাৎক্ষণিক সহায়তা',
                    'title' => 'এখনই চিকিৎসা সাহায্য প্রয়োজন?',
                    'primary_button_text' => 'জরুরি কল করুন',
                    'secondary_button_text' => 'দিকনির্দেশনা',
                ],
            ]),
            $this->row('critical.cta', [
                'badge' => 'AMZ Critical Care',
                'title' => "Expert Care.\nClear Guidance.\nWhen It Matters Most.",
                'subtitle' => "Explore AMZ's critical-care services or connect with the hospital for assistance.",
                'primary_button_text' => 'Contact AMZ',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Find a Doctor',
                'secondary_button_url' => '/find-doctor',
                'bn' => [
                    'badge' => 'এএমজেড ক্রিটিক্যাল কেয়ার',
                    'title' => "বিশেষজ্ঞ সেবা।\nস্পষ্ট নির্দেশনা।\nযখন সবচেয়ে দরকার।",
                    'primary_button_text' => 'এএমজেড-এ যোগাযোগ',
                    'secondary_button_text' => 'ডাক্তার খুঁজুন',
                ],
            ]),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function criticalSingle(): array
    {
        return [
            $this->row('critical_single.hero', [
                'badge' => 'Critical Care',
                'bn' => ['badge' => 'ক্রিটিক্যাল কেয়ার'],
            ]),
            $this->row('critical_single.gallery', [
                'badge' => 'Inside the Unit',
                'title' => 'Inside Our Critical Care Environment',
                'bn' => [
                    'badge' => 'ইউনিটের ভিতরে',
                    'title' => 'আমাদের ক্রিটিক্যাল কেয়ার পরিবেশ',
                ],
            ]),
            $this->row('critical_single.faq', [
                'badge' => 'Frequently Asked Questions',
                'title' => 'Common Questions About {name}',
                'bn' => [
                    'badge' => 'সচরাচর জিজ্ঞাসা',
                    'title' => '{name} সম্পর্কে সাধারণ প্রশ্ন',
                ],
            ]),
            $this->row('critical_single.cta', [
                'primary_button_text' => 'Contact AMZ',
                'primary_button_url' => 'tel:10699',
                'secondary_button_text' => 'Find a Specialist',
                'secondary_button_url' => '/find-doctor',
                'bn' => [
                    'primary_button_text' => 'এএমজেড-এ যোগাযোগ',
                    'secondary_button_text' => 'বিশেষজ্ঞ খুঁজুন',
                ],
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function row(string $key, array $data): array
    {
        $bn = $data['bn'] ?? [];
        unset($data['bn']);

        $items = $data['items'] ?? [];
        unset($data['items']);

        $payload = $data['payload'] ?? [];
        unset($data['payload']);

        if ($items !== []) {
            $payload['items'] = $items;
        }

        $row = [
            'section_key' => $key,
            'badge' => $data['badge'] ?? null,
            'title' => $data['title'] ?? $key,
            'subtitle' => $data['subtitle'] ?? null,
            'primary_button_text' => $data['primary_button_text'] ?? null,
            'primary_button_url' => $data['primary_button_url'] ?? null,
            'secondary_button_text' => $data['secondary_button_text'] ?? null,
            'secondary_button_url' => $data['secondary_button_url'] ?? null,
            'image' => $data['image'] ?? null,
            'payload' => $payload === [] ? null : $payload,
        ];

        if ($bn !== []) {
            $row['translations'] = ['bn' => $bn];
        }

        return $row;
    }
}
