<?php

namespace Modules\FRONTEND\Support;

/**
 * Starting chrome and cards for a Centre page — copied into that centre's
 * payload / centre_contents so each page can then be edited on its own.
 */
class CentrePageDefaults
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        return [
            'hero' => ['badge' => 'Center of Excellence'],
            'identity' => [
                'badge' => 'Center identity',
                'title' => 'Specialized Expertise, Connected Around You.',
                'subtitle' => 'A Center of Excellence brings focused specialists, services and supporting capabilities together around a specific area of care.',
            ],
            'needs' => [
                'badge' => 'Patient need',
                'title' => 'Is This Center Right for You?',
                'subtitle' => 'Explore the types of healthcare needs this Center is designed to support.',
            ],
            'about' => [
                'badge' => 'Center overview',
                'title' => 'About the Center',
            ],
            'specialists' => [
                'badge' => 'Human expertise',
                'title' => 'Meet the Specialists Behind the Center',
                'subtitle' => 'Explore specialists associated with this Center.',
            ],
            'faq' => [
                'badge' => 'Helpful answers',
                'title' => 'Questions About This Center?',
            ],
            'cta' => [
                'badge' => 'Your next step',
                'title' => 'Specialized Care, Designed Around You.',
                'subtitle' => 'Connect with the right specialist and take the next step in your care.',
                'primary_button_text' => 'Book Appointment',
                'primary_button_url' => '/appointments/book',
                'secondary_button_text' => 'Meet Specialists',
                'secondary_button_url' => '#specialists',
            ],
        ];
    }

    /**
     * @return array<int, array{type: string, icon: string, title: string, body: string, sort_order: int}>
     */
    public static function identityItems(): array
    {
        return [
            ['type' => 'identity', 'icon' => 'target', 'title' => 'Focused Expertise', 'body' => 'Care organized around a defined area of patient need.', 'sort_order' => 1],
            ['type' => 'identity', 'icon' => 'users', 'title' => 'Specialist Team', 'body' => 'Relevant specialists work together across the care journey.', 'sort_order' => 2],
            ['type' => 'identity', 'icon' => 'sparkles', 'title' => 'Advanced Care', 'body' => 'Specialized services and capabilities brought into connected care.', 'sort_order' => 3],
            ['type' => 'identity', 'icon' => 'layers', 'title' => 'Coordinated Journey', 'body' => 'Your next step is easier to understand and navigate.', 'sort_order' => 4],
        ];
    }

    /**
     * @return array<int, array{type: string, title: string, body: string, sort_order: int}>
     */
    public static function faqs(string $title): array
    {
        return [
            [
                'type' => 'faq',
                'title' => 'What does this Center specialize in?',
                'body' => $title.' brings focused expertise, specialized services and coordinated patient support together around each person\'s care needs.',
                'sort_order' => 1,
            ],
            [
                'type' => 'faq',
                'title' => 'Which specialists work here?',
                'body' => 'Use Find a Doctor to explore specialists associated with this Center.',
                'sort_order' => 2,
            ],
            [
                'type' => 'faq',
                'title' => 'How do I book an appointment?',
                'body' => 'Choose a specialist profile and continue through the booking journey, or call the hospital hotline for support.',
                'sort_order' => 3,
            ],
        ];
    }
}
