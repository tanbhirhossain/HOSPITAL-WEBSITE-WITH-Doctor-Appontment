<?php

namespace Modules\FRONTEND\Support;

use Illuminate\Support\Str;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareTeamMember;
use Modules\FRONTEND\Models\CareUnit;

/**
 * Shapes a care_units row into the props CriticalCare/Show.vue already consumes.
 */
class CareUnitPresenter
{
    /**
     * Listing card.
     *
     * @return array<string, mixed>
     */
    public static function card(CareUnit $unit): array
    {
        $t = $unit->translations;
        $slug = $unit->slug;
        $url = self::unitUrl($slug);

        return [
            'id' => $unit->id,
            'title' => Localized::pick($unit->title, $t, 'title') ?: $unit->title,
            'slug' => $slug,
            'lead' => Localized::pick($unit->hero_badge_title, $t, 'hero_badge_title'),
            'body' => Localized::pick($unit->short_description, $t, 'short_description'),
            'image' => $unit->cardImageUrl,
            'action_text' => 'Explore '.$unit->title,
            'action_url' => $url,
            'featured' => $slug === 'icu',
            'number' => $slug === 'icu' ? 'FEATURED UNIT' : null,
        ];
    }

    /**
     * Full unit page.
     *
     * @return array<string, mixed>
     */
    public static function page(CareUnit $unit): array
    {
        $t = is_array($unit->translations) ? $unit->translations : [];
        $pick = fn (?string $value, string $field): ?string => Localized::pick($value, $t, $field);

        $highlights = is_array($unit->overview_highlights) ? $unit->overview_highlights : [];
        $checks = [];
        $points = [];
        foreach ($highlights as $item) {
            if (is_string($item) && $item !== '') {
                $checks[] = $item;
                continue;
            }
            if (is_array($item) && filled($item['title'] ?? null)) {
                $checks[] = (string) $item['title'];
                $points[] = [
                    'title' => $item['title'],
                    'body' => $item['description'] ?? $item['body'] ?? '',
                    'icon' => $item['icon'] ?? 'activity',
                ];
            }
        }

        $features = [];
        foreach (array_values(is_array($unit->feature_cards) ? $unit->feature_cards : []) as $index => $item) {
            if (! is_array($item) || blank($item['title'] ?? null)) {
                continue;
            }
            $features[] = [
                'number' => $item['number'] ?? $item['step'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'title' => $item['title'],
                'icon' => $item['icon'] ?? 'activity',
            ];
        }

        $steps = [];
        foreach (array_values(is_array($unit->process_steps) ? $unit->process_steps : []) as $index => $item) {
            if (! is_array($item) || blank($item['title'] ?? null)) {
                continue;
            }
            $steps[] = [
                'number' => (string) ($item['step'] ?? $item['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)),
                'title' => $item['title'],
                'body' => $item['description'] ?? $item['body'] ?? '',
                'icon' => $item['icon'] ?? 'activity',
            ];
        }

        [$roles, $cards] = self::teamGroups($unit);

        $assistances = [];
        foreach (is_array($unit->assistances) ? $unit->assistances : [] as $item) {
            if (! is_array($item) || blank($item['title'] ?? null)) {
                continue;
            }
            $assistances[] = [
                'title' => $item['title'],
                'body' => $item['description'] ?? $item['body'] ?? '',
            ];
        }

        $faqs = [];
        foreach (is_array($unit->faqs) ? $unit->faqs : [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $title = $item['question'] ?? $item['title'] ?? null;
            $body = $item['answer'] ?? $item['body'] ?? null;
            if (blank($title)) {
                continue;
            }
            $faqs[] = ['title' => $title, 'body' => $body];
        }

        $paragraphs = array_values(array_filter(array_map(
            'trim',
            preg_split('/\n\s*\n/', (string) $pick($unit->overview_content, 'overview_content')) ?: [],
        )));

        $quote = $pick($unit->overview_quote, 'overview_quote');
        $kicker = $pick($unit->overview_tagline, 'overview_tagline');
        $quoteIsTitle = filled($quote) && mb_strlen($quote) <= 90 && ! str_contains($quote, '. ');

        $pills = is_array($unit->hero_pills) ? array_values(array_filter($unit->hero_pills, 'is_string')) : [];
        $ctaMeta = CriticalCareUnitPages::meta($unit->slug)['cta'] ?? [];
        if (! is_array($ctaMeta)) {
            $ctaMeta = [];
        }

        return [
            'id' => $unit->id,
            'slug' => $unit->slug,
            'title' => $pick($unit->title, 'title') ?: $unit->title,
            'hero_title' => $pick($unit->hero_title, 'hero_title'),
            'hero_lead' => $pick($unit->hero_description, 'hero_description'),
            'image' => $unit->heroImageUrl,
            'pills' => $pills,
            'overlay' => array_filter([
                'kicker' => $pick($unit->hero_badge_title, 'hero_badge_title'),
                'title' => $pick($unit->hero_badge_subtitle, 'hero_badge_subtitle'),
                'checks' => $checks,
            ]),
            'features' => $features,
            'understanding' => (blank($quote) && blank($kicker) && $paragraphs === []) ? null : [
                'kicker' => $kicker,
                'title' => $quoteIsTitle ? $quote : ($kicker ?: $quote),
                'headline' => $quoteIsTitle ? ($paragraphs[0] ?? null) : $quote,
                'paragraphs' => $quoteIsTitle ? array_slice($paragraphs, 1) : $paragraphs,
            ],
            'environment' => array_filter([
                'image' => $unit->overviewBannerUrl,
                'caption' => $pick($unit->overview_banner_title, 'overview_banner_title'),
                'points' => $points,
            ]),
            'journey' => $steps === [] ? null : [
                'kicker' => $pick($unit->process_tagline, 'process_tagline'),
                'title' => $pick($unit->process_title, 'process_title'),
                'steps' => $steps,
            ],
            'team' => ($roles === [] && $cards === [] && blank($unit->team_section_title)) ? null : [
                'kicker' => $pick($unit->team_badge_text, 'team_badge_text'),
                'title' => $pick($unit->team_section_title, 'team_section_title'),
                'roles' => $roles,
                'cards' => $cards,
            ],
            'gallery' => $unit->galleryItems(),
            'gallery_visible' => (bool) ($unit->gallery_visible ?? false),
            'family' => (blank($unit->assistance_title) && $assistances === []) ? null : [
                'image' => $unit->assistanceImageUrl,
                'title' => $pick($unit->assistance_title, 'assistance_title'),
                'items' => $assistances,
            ],
            'faqs' => $faqs,
            'cta' => (blank($unit->cta_title) && blank($unit->cta_description)) ? null : [
                'kicker' => $ctaMeta['kicker'] ?? null,
                'title' => $pick($unit->cta_title, 'cta_title'),
                'lead' => $pick($unit->cta_description, 'cta_description'),
                'secondary_text' => $ctaMeta['secondary_text'] ?? null,
            ],
            'faq_title' => $pick($unit->faq_title, 'faq_title'),
        ];
    }

    public static function unitUrl(?string $slug): string
    {
        if (blank($slug)) {
            return '/critical-care';
        }

        return route('critical-care.show', $slug, false);
    }

    public static function teamUrl(?string $unitSlug, ?string $teamSlug): string
    {
        if (blank($unitSlug) || blank($teamSlug)) {
            return '/critical-care';
        }

        return route('critical-care.team', ['slug' => $unitSlug, 'team' => $teamSlug], false);
    }

    /**
     * One team group (Critical Care Team, Nursing, Supporting) with members.
     *
     * @return array<string, mixed>|null
     */
    public static function teamPage(CareUnit $unit, string $teamSlug): ?array
    {
        [, $cards] = self::teamGroups($unit, withMembers: true);

        foreach ($cards as $card) {
            if (($card['slug'] ?? '') === $teamSlug) {
                return $card;
            }
        }

        return null;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<string, mixed>>}
     */
    private static function teamGroups(CareUnit $unit, bool $withMembers = false): array
    {
        $roles = self::hubRoles($unit);

        if (! $unit->relationLoaded('teams')) {
            $unit->load([
                'teams' => static fn ($query) => $query->active()->ordered(),
                'teams.members' => static fn ($query) => $query->active()->ordered(),
            ]);
        }

        if ($unit->teams->isNotEmpty()) {
            $cards = $unit->teams
                ->filter(static fn (CareTeam $team): bool => $team->is_active)
                ->values()
                ->map(function (CareTeam $team) use ($unit, $withMembers): array {
                    $card = [
                        'slug' => $team->slug,
                        'initials' => $team->initials(),
                        'title' => $team->title,
                        'lead' => $team->lead,
                        'action' => $team->action_label ?: 'Meet the Team',
                        'url' => self::teamUrl($unit->slug, $team->slug),
                    ];

                    if ($withMembers) {
                        $card['members'] = $team->members
                            ->filter(static fn (CareTeamMember $member): bool => $member->is_active)
                            ->values()
                            ->map(static fn (CareTeamMember $member): array => self::memberFromModel($member))
                            ->all();
                    }

                    return $card;
                })
                ->all();

            return [$roles, array_merge($cards, self::serviceCards($unit))];
        }

        $cards = [];

        foreach (is_array($unit->team_roles) ? $unit->team_roles : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = $item['role'] ?? $item['title'] ?? null;
            if (blank($name)) {
                continue;
            }

            $lead = $item['description'] ?? $item['lead'] ?? '';
            $members = self::members($item['members'] ?? []);
            if ($members === [] && blank($lead)) {
                continue;
            }

            $teamSlug = $item['slug'] ?? Str::slug((string) $name);
            $card = [
                'slug' => $teamSlug,
                'initials' => $item['initials'] ?? strtoupper(substr((string) $name, 0, 2)),
                'title' => $name,
                'lead' => $lead,
                'action' => $item['action'] ?? 'Meet the Team',
                'url' => self::teamUrl($unit->slug, $teamSlug),
            ];
            if ($withMembers) {
                $card['members'] = $members;
            }
            $cards[] = $card;
        }

        return [$roles, $cards];
    }

    /**
     * @return array<int, string>
     */
    private static function hubRoles(CareUnit $unit): array
    {
        $roles = [];

        foreach (is_array($unit->team_roles) ? $unit->team_roles : [] as $item) {
            if (is_string($item) && $item !== '') {
                $roles[] = $item;
                continue;
            }
            if (! is_array($item)) {
                continue;
            }

            $name = $item['role'] ?? $item['title'] ?? null;
            $lead = $item['description'] ?? $item['lead'] ?? '';
            $members = self::members($item['members'] ?? []);

            if (filled($name) && $members === [] && blank($lead)) {
                $roles[] = (string) $name;
            }
        }

        return $roles;
    }

    /**
     * Centre / department “View Services” cards from the Word doc.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function serviceCards(CareUnit $unit): array
    {
        $out = [];

        foreach (is_array($unit->team_roles) ? $unit->team_roles : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '' || str_starts_with($url, '/critical-care/')) {
                continue;
            }

            $name = $item['role'] ?? $item['title'] ?? null;
            if (blank($name)) {
                continue;
            }

            $out[] = [
                'slug' => $item['slug'] ?? Str::slug((string) $name),
                'initials' => $item['initials'] ?? strtoupper(substr((string) $name, 0, 2)),
                'title' => (string) $name,
                'lead' => $item['description'] ?? $item['lead'] ?? '',
                'action' => $item['action'] ?? 'View Services',
                'url' => $url,
            ];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private static function memberFromModel(CareTeamMember $member): array
    {
        return [
            'id' => $member->id,
            'name' => $member->name,
            'role' => $member->role ?: '',
            'photo' => $member->photoUrl,
            'qualification' => $member->qualification ?: '',
            'bio' => $member->bio ?: '',
            'url' => null,
        ];
    }

    /**
     * @param  mixed  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function members(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row) || blank($row['name'] ?? null)) {
                continue;
            }
            $out[] = [
                'name' => $row['name'],
                'role' => $row['role'] ?? $row['designation'] ?? '',
                'photo' => $row['photo'] ?? null,
                'qualification' => $row['qualification'] ?? '',
                'bio' => $row['bio'] ?? '',
                'url' => $row['url'] ?? null,
            ];
        }

        return $out;
    }
}
