<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Services\Concerns\ReadsContent;
use Modules\FRONTEND\Support\Html;
use Modules\FRONTEND\Support\Localized;
use Modules\FRONTEND\Support\PageContent;

/**
 * The news / blog listing and detail pages.
 *
 * Both kinds share the `articles` table; `kind` keeps the two public lists
 * separate while one admin screen maintains them. Guides and videos are
 * still blogs — they are flagged in `meta.format` so the hub can pick them
 * out without a second table.
 */
class ArticleService
{
    use ReadsContent;

    public const PER_PAGE = 9;

    /**
     * @return array<string, mixed>
     */
    public function index(string $kind, ?int $perPage = null): array
    {
        $articles = $this->paginate($kind, $perPage ?? self::PER_PAGE);

        return [
            'articles' => $this->transform($articles->getCollection()),
            'pagination' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'per_page' => $articles->perPage(),
                'total' => $articles->total(),
                'has_more' => $articles->hasMorePages(),
            ],
            'kind' => $kind,
        ];
    }

    /**
     * The /blogs hub: topic guides, short videos, then latest news.
     *
     * @return array<string, mixed>
     */
    public function library(): array
    {
        return [
            'guides' => $this->transform($this->formatted(Article::BLOG, 'guide', 5)),
            'videos' => $this->transform($this->formatted(Article::BLOG, 'video', 4)),
            'news' => $this->transform(
                $this->query(
                    Article::class,
                    fn (Builder $q) => $q
                        ->active()
                        ->published()
                        ->ofKind(Article::NEWS)
                        ->ordered()
                        ->limit(3),
                ),
            ),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function show(string $slug): ?array
    {
        /** @var Article|null $article */
        $article = $this->query(
            Article::class,
            fn (Builder $q) => $q->active()->published()->where('slug', $slug),
        )->first();

        if ($article === null) {
            return null;
        }

        $related = $this->query(
            Article::class,
            fn (Builder $q) => $q
                ->active()
                ->published()
                ->where('kind', $article->kind)
                ->whereKeyNot($article->id)
                ->when(
                    $article->kind === Article::BLOG,
                    fn (Builder $inner) => $inner->standard(),
                )
                ->orderByDesc('published_at')
                ->limit(6),
        );

        $title = Localized::pick($article->title, $article->translations, 'title');
        $excerpt = Localized::pick($article->excerpt, $article->translations, 'excerpt');
        $body = Localized::pick((string) $article->body, $article->translations, 'body') ?? '';
        $parsed = $this->parseBody($body);
        $meta = is_array($article->meta) ? $article->meta : [];
        $reviewerName = is_string($meta['reviewer'] ?? null) ? $meta['reviewer'] : null;
        $reviewerSlug = is_string($meta['reviewer_slug'] ?? null) ? $meta['reviewer_slug'] : null;

        $updated = $article->updated_at;
        $published = $article->published_at;
        $showUpdated = $updated && $published && $updated->gt($published->copy()->addDay());

        return [
            'article' => [
                'id' => $article->id,
                'kind' => $article->kind,
                'title' => $title,
                'slug' => $article->slug,
                'excerpt' => $excerpt,
                'body' => $body,
                'is_html' => Html::isRich($body),
                'image' => $article->imageUrl ?: $article->image,
                'author' => $article->author,
                'author_image' => is_string($meta['author_image'] ?? null) ? $meta['author_image'] : null,
                'category' => $article->category,
                'published_at' => $published?->toDateString(),
                'published_label' => $published?->format('M j, Y'),
                'updated_label' => $showUpdated ? $updated->format('M j, Y') : null,
                'read_minutes' => $this->readMinutes(strip_tags($body)),
                'sections' => $parsed['sections'],
                'toc' => $parsed['toc'],
                'reviewer' => $reviewerName ? [
                    'name' => $reviewerName,
                    'specialty' => is_string($meta['reviewer_specialty'] ?? null) ? $meta['reviewer_specialty'] : null,
                    'image' => is_string($meta['reviewer_image'] ?? null) ? $meta['reviewer_image'] : null,
                    'url' => $reviewerSlug
                        ? '/doctors/profile/'.$reviewerSlug
                        : '/find-doctor',
                ] : null,
            ],
            'related' => $this->transform($related->take(3)),
            'sidebar' => $this->transform($related->slice(3, 3)->values()),
        ];
    }

    /**
     * @param  iterable<Article>  $articles
     * @return array<int, array<string, mixed>>
     */
    public function transform(iterable $articles): array
    {
        return \Illuminate\Support\Collection::make($articles)
            ->map(function (Article $article): array {
                $meta = is_array($article->meta) ? $article->meta : [];

                return [
                    'id' => $article->id,
                    'kind' => $article->kind,
                    'title' => Localized::pick($article->title, $article->translations, 'title'),
                    'slug' => $article->slug,
                    'excerpt' => Localized::pick($article->excerpt, $article->translations, 'excerpt'),
                    'image' => $article->imageUrl ?: $article->image,
                    'author' => $article->author,
                    'category' => $article->category,
                    'format' => is_string($meta['format'] ?? null) ? $meta['format'] : 'article',
                    'icon' => is_string($meta['icon'] ?? null) ? $meta['icon'] : null,
                    'kicker' => is_string($meta['kicker'] ?? null) ? $meta['kicker'] : $article->category,
                    'duration' => is_string($meta['duration'] ?? null) ? $meta['duration'] : null,
                    'published_at' => $article->published_at?->toDateString(),
                    'published_label' => $article->published_at?->format('M j, Y'),
                    'published_month' => $article->published_at?->format('F Y'),
                    'url' => route('blog.show', ['slug' => $article->slug], false),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{sections: array<int, array{id: ?string, title: ?string, body: string}>, toc: array<int, array{id: string, title: string}>}
     */
    private function parseBody(string $body): array
    {
        $text = trim($body);

        if ($text === '') {
            return ['sections' => [], 'toc' => []];
        }

        $chunks = preg_split('/^##\s+(.+)$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($chunks === false || count($chunks) === 1) {
            return [
                'sections' => [['id' => null, 'title' => null, 'body' => $text]],
                'toc' => [],
            ];
        }

        $sections = [];
        $toc = [];
        $preamble = trim((string) $chunks[0]);

        if ($preamble !== '') {
            $sections[] = ['id' => null, 'title' => null, 'body' => $preamble];
        }

        for ($i = 1, $count = count($chunks); $i < $count; $i += 2) {
            $title = trim((string) $chunks[$i]);
            $sectionBody = trim((string) ($chunks[$i + 1] ?? ''));
            $id = Str::slug($title);

            $sections[] = ['id' => $id, 'title' => $title, 'body' => $sectionBody];
            $toc[] = ['id' => $id, 'title' => $title];
        }

        return ['sections' => $sections, 'toc' => $toc];
    }

    private function readMinutes(string $body): int
    {
        $words = str_word_count(trim($body));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * @return \Illuminate\Support\Collection<int, Article>
     */
    private function formatted(string $kind, string $format, int $limit)
    {
        return $this->query(
            Article::class,
            fn (Builder $q) => $q
                ->active()
                ->published()
                ->ofKind($kind)
                ->ofFormat($format)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit($limit),
        );
    }

    private function paginate(string $kind, int $perPage): LengthAwarePaginator
    {
        if (! PageContent::tableReady('articles')) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        }

        try {
            $query = Article::query()
                ->active()
                ->published()
                ->ofKind($kind)
                ->ordered();

            if ($kind === Article::BLOG) {
                $query->standard();
            }

            return $query->paginate($perPage)->withQueryString();
        } catch (\Throwable) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        }
    }
}
