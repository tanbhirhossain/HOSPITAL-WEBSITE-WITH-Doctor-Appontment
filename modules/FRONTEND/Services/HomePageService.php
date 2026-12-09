<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\DOCTOR\Models\Department;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\HealthPackage;
use Modules\SITE\Models\HeroSlide;
use Modules\FRONTEND\Models\Partner;
use Modules\FRONTEND\Models\QuickAction;
use Modules\FRONTEND\Models\SiteStat;
use Modules\FRONTEND\Models\Testimonial;
use Modules\FRONTEND\Services\Concerns\ReadsContent;
use Modules\FRONTEND\Support\DepartmentPresenter;
use Modules\FRONTEND\Support\PageContent;

/**
 * Assembles every block rendered by the homepage.
 *
 * Headings/buttons come from the DOCTOR module's `page_sections`; the
 * repeating lists come from this module's own tables. Both are optional —
 * an unseeded install renders the layout with empty states.
 */
class HomePageService
{
    use ReadsContent;

    /** Section keys the homepage renders, in page order. */
    public const SECTION_KEYS = [
        'hero',
        'departments',
        'centres',
        'packages',
        'news',
        'blogs',
        'corporate',
        'stories',
        'bottom_cta',
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        return [
            'sections' => $this->sections(),
            'heroSlides' => $this->heroSlides(),
            'quickActions' => $this->quickActions(),
            'departments' => $this->departments(),
            'centres' => $this->centres(),
            'packages' => $this->packages(),
            'news' => $this->articles(Article::NEWS),
            'blogs' => $this->articles(Article::BLOG),
            'partners' => $this->partners(),
            'testimonials' => $this->testimonials(),
            'stats' => $this->stats(),
            'mapEmbedUrl' => PageContent::setting('map.embed_url'),
            'hotline' => PageContent::setting('hotline.number', '10699'),
        ];
    }

    /**
     * Every homepage section, keyed and always present so the Vue page
     * never has to v-if a heading it expects to exist.
     *
     * @return array<string, array<string, mixed>>
     */
    public function sections(): array
    {
        $stored = PageContent::sections();

        $out = [];
        foreach (self::SECTION_KEYS as $key) {
            $out[$key] = $stored[$key] ?? \Modules\FRONTEND\Support\PageSectionPresenter::empty($key);
        }

        return $out;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function heroSlides(): array
    {
        return $this->all(HeroSlide::class)
            ->map(fn (HeroSlide $slide): array => [
                'id' => $slide->id,
                'title' => $slide->title,
                'heading_title' => $slide->heading_title,
                'highlight_text' => $slide->highlight_text,
                'image' => $slide->imageUrl ?? $slide->image,
                'alt_text' => $slide->alt_text,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickActions(): array
    {
        return $this->all(QuickAction::class)
            ->map(fn (QuickAction $action): array => [
                'id' => $action->id,
                'label_lines' => $action->label_lines,
                'label' => str_replace('|', ' ', (string) $action->label),
                'url' => $this->quickActionUrl($action),
                'icon' => $action->icon,
            ])
            ->values()
            ->all();
    }

    /**
     * Featured departments first, then the rest — the homepage grid and its
     * category filter are driven by whatever the admin has published.
     *
     * @return array<int, array<string, mixed>>
     */
    public function departments(): array
    {
        return collect(DepartmentPresenter::collection(
            $this->query(
                Department::class,
                fn ($q) => $q
                    ->with('category')
                    ->withCount('doctors')
                    ->active()
                    ->orderByDesc('is_featured')
                    ->ordered()
                    ->limit(6),
            ),
        ))
            ->map(function (array $department): array {
                $department['description'] = Str::limit((string) ($department['description'] ?? ''), 105);

                return $department;
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function centres(): array
    {
        return $this->all(Centre::class, null, 6)
            ->map(fn (Centre $centre): array => [
                'id' => $centre->id,
                'title' => $centre->title,
                'description' => $centre->description,
                'image' => $centre->image_url ?? $centre->image,
                'link_url' => $centre->link_url,
                'link_label' => $centre->link_label ?? 'Explore Center',
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function packages(): array
    {
        return $this->all(HealthPackage::class)
            ->map(fn (HealthPackage $package): array => [
                'id' => $package->id,
                'title' => $package->title,
                'summary' => $package->summary,
                'icon' => $package->icon ?? 'stethoscope',
                'is_featured' => (bool) $package->is_featured,
                'link_url' => $this->packageUrl($package),
                'prices' => [
                    'weekly' => $package->priceFor('weekly'),
                    'monthly' => $package->priceFor('monthly'),
                    'yearly' => $package->priceFor('yearly'),
                ],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function articles(string $kind, int $limit = 3): array
    {
        /** @var Collection<int, Article> $articles */
        $articles = $this->all(
            Article::class,
            fn ($q) => $q
                ->ofKind($kind)
                ->published()
                ->when($kind === Article::BLOG, fn ($inner) => $inner->standard()),
            $limit,
        );

        return $articles
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'image' => $article->image,
                'author' => $article->author,
                'published_at' => $article->published_at?->toDateString(),
                'published_label' => $article->published_at?->format('j F Y'),
                'url' => route('blog.show', ['slug' => $article->slug], false),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function partners(): array
    {
        return $this->all(Partner::class)
            ->map(fn (Partner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'logo' => $partner->logo,
                'url' => $partner->url,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function testimonials(): array
    {
        return $this->all(Testimonial::class)
            ->map(fn (Testimonial $testimonial): array => [
                'id' => $testimonial->id,
                'patient_name' => $testimonial->patient_name,
                'role' => $testimonial->role,
                'quote' => $testimonial->quote,
                'rating' => (int) $testimonial->rating,
                'stars' => $testimonial->stars,
                'photo' => $testimonial->photo,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function stats(): array
    {
        return $this->all(SiteStat::class)
            ->map(fn (SiteStat $stat): array => [
                'id' => $stat->id,
                'label' => $stat->label,
                'value' => $stat->value,
            ])
            ->values()
            ->all();
    }

    private function packageUrl(HealthPackage $package): string
    {
        $link = trim((string) $package->link_url);

        if ($link !== '' && str_starts_with($link, '/health-packages')) {
            return $link;
        }

        return '/health-packages/'.$package->id;
    }

    /** The Emergency Call tile opens /emergency, not a raw tel: link. */
    private function quickActionUrl(QuickAction $action): string
    {
        $url = trim((string) $action->url);
        $label = strtolower((string) $action->label);

        if (str_contains($label, 'emergency') && (str_starts_with($url, 'tel:') || $url === '' || $url === '#')) {
            return '/emergency';
        }

        return $url !== '' ? $url : '#';
    }
}
