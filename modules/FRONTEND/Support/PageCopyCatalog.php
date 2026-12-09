<?php

namespace Modules\FRONTEND\Support;

/**
 * Admin schema for the editable chrome on About, Centres and Critical Care.
 *
 * Keys match `page_sections.section_key`. Seeded values live in
 * PageCopySeeder; this file only describes which fields the editor shows.
 */
class PageCopyCatalog
{
    /**
     * @return array<string, array{label: string, sections: array<string, array<string, mixed>>}>
     */
    public static function pages(): array
    {
        return [
            'about' => [
                'label' => 'About',
                'sections' => [
                    'about.hero' => ['label' => 'Hero', 'fields' => ['title', 'subtitle']],
                    'about.mission' => ['label' => 'Mission & Vision', 'fields' => ['badge', 'title'], 'items' => ['icon', 'title', 'body']],
                    'about.values' => ['label' => 'Values', 'fields' => ['badge', 'title'], 'items' => ['icon', 'title', 'body']],
                    'about.why' => ['label' => 'Why AMZ', 'fields' => ['badge', 'title'], 'items' => ['icon', 'title', 'body']],
                    'about.chairman' => ['label' => 'Chairman', 'fields' => ['badge', 'title', 'subtitle', 'image'], 'items' => ['body']],
                    'about.md' => ['label' => 'Managing Director', 'fields' => ['badge', 'title', 'image'], 'items' => ['body']],
                    'about.ceo' => ['label' => 'CEO', 'fields' => ['badge', 'title', 'subtitle', 'image']],
                    'about.facilities' => ['label' => 'Facilities', 'fields' => ['badge', 'title'], 'items' => ['title', 'image']],
                    'about.trust' => ['label' => 'Trust & Quality', 'fields' => ['badge', 'title'], 'items' => ['icon', 'title', 'body']],
                    'about.cta' => ['label' => 'Closing CTA', 'fields' => ['title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
            'centres' => [
                'label' => 'Centres listing',
                'sections' => [
                    'centres.hero' => ['label' => 'Hero', 'fields' => ['badge', 'title', 'subtitle', 'image'], 'items' => ['icon', 'title']],
                    'centres.difference' => ['label' => 'What makes a centre different', 'fields' => ['badge', 'title', 'subtitle'], 'items' => ['icon', 'title', 'body']],
                    'centres.explore' => ['label' => 'Explore centres', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text']],
                    'centres.needs' => ['label' => 'Looking for specialized care', 'fields' => ['badge', 'title', 'subtitle']],
                    'centres.spotlight' => ['label' => 'Featured spotlight labels', 'fields' => ['badge'], 'items' => ['icon', 'title']],
                    'centres.journey' => ['label' => 'Connected journey', 'fields' => ['badge', 'title', 'subtitle'], 'items' => ['icon', 'title']],
                    'centres.specialists' => ['label' => 'Meet the specialists', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url']],
                    'centres.services' => ['label' => 'Services', 'fields' => ['badge', 'title', 'subtitle']],
                    'centres.path' => ['label' => 'Your journey', 'fields' => ['badge', 'title'], 'items' => ['number', 'title', 'body']],
                    'centres.faq' => ['label' => 'FAQ', 'fields' => ['badge', 'title'], 'items' => ['title', 'body']],
                    'centres.urgent' => ['label' => 'Urgent care', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                    'centres.cta' => ['label' => 'Closing CTA', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
            'centres_single' => [
                'label' => 'Centre page chrome',
                'sections' => [
                    'centres_single.hero' => ['label' => 'Hero kicker & chips', 'fields' => ['badge'], 'items' => ['icon', 'title']],
                    'centres_single.identity' => ['label' => 'Center identity', 'fields' => ['badge', 'title', 'subtitle'], 'items' => ['icon', 'title', 'body']],
                    'centres_single.needs' => ['label' => 'Is this center right', 'fields' => ['badge', 'title', 'subtitle']],
                    'centres_single.about' => ['label' => 'About the center', 'fields' => ['badge', 'title']],
                    'centres_single.related' => ['label' => 'Related centres', 'fields' => ['badge', 'title', 'subtitle']],
                    'centres_single.specialists' => ['label' => 'Specialists', 'fields' => ['badge', 'title', 'subtitle']],
                    'centres_single.faq' => ['label' => 'FAQ', 'fields' => ['badge', 'title'], 'items' => ['title', 'body']],
                    'centres_single.cta' => ['label' => 'Closing CTA', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
            'critical' => [
                'label' => 'Critical Care listing',
                'sections' => [
                    'critical.hero' => ['label' => 'Hero', 'fields' => ['badge', 'title', 'subtitle', 'image'], 'items' => ['title']],
                    'critical.quick' => ['label' => 'Quick links', 'items' => ['icon', 'title', 'body', 'url']],
                    'critical.moments' => ['label' => 'Critical moments', 'fields' => ['badge', 'title', 'subtitle']],
                    'critical.levels' => ['label' => 'Levels of care', 'fields' => ['badge', 'title', 'subtitle']],
                    'critical.journey' => ['label' => 'Journey', 'fields' => ['badge', 'title', 'subtitle']],
                    'critical.emergency' => ['label' => 'Emergency bar', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                    'critical.cta' => ['label' => 'Closing CTA', 'fields' => ['badge', 'title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
            'critical_single' => [
                'label' => 'Critical Care unit chrome',
                'sections' => [
                    'critical_single.hero' => ['label' => 'Hero kicker', 'fields' => ['badge']],
                    'critical_single.gallery' => ['label' => 'Gallery', 'fields' => ['badge', 'title']],
                    'critical_single.faq' => ['label' => 'FAQ heading', 'fields' => ['badge', 'title']],
                    'critical_single.cta' => ['label' => 'Closing CTA buttons', 'fields' => ['primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
            'emergency' => [
                'label' => 'Emergency',
                'sections' => [
                    'emergency.hero' => ['label' => 'Hero', 'fields' => ['badge', 'title', 'subtitle']],
                    'emergency.cta' => ['label' => 'Closing bar', 'fields' => ['title', 'subtitle', 'primary_button_text', 'primary_button_url', 'secondary_button_text', 'secondary_button_url']],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function sectionsFor(string $page): array
    {
        return self::pages()[$page]['sections'] ?? [];
    }
}
