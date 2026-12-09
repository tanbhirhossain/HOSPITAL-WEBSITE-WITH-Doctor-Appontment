<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Requests\Article\IndexArticleRequest;
use Modules\FRONTEND\Requests\Article\StoreArticleRequest;
use Modules\FRONTEND\Requests\Article\UpdateArticleRequest;
use Modules\FRONTEND\Services\AdminArticleService;
use Modules\FRONTEND\Support\Html;

/**
 * Admin CRUD for news and blog posts.
 *
 * Separate from ArticleController, which serves the public /news, /blogs
 * and /blog/{slug} pages and is deliberately read-only.
 */
class AdminArticleController extends Controller
{
    public function __construct(
        private readonly AdminArticleService $service,
    ) {}

    public function index(IndexArticleRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'published_at', 'desc'));

        return Inertia::render('FRONTEND::Article/Admin/Index', [
            'articles' => $this->service->toDataTable($paginator, fn (Article $article): array => [
                'id' => $article->id,
                'kind' => $article->kind,
                'title' => \Illuminate\Support\Str::limit((string) $article->title, 72),
                'slug' => $article->slug,
                'excerpt' => \Illuminate\Support\Str::limit((string) ($article->excerpt ?? ''), 90),
                'image' => $article->image,
                'image_url' => $article->imageUrl,
                'author' => $article->author,
                'published_at' => $article->published_at?->toDateString(),
                'published_at_human' => $article->published_at?->diffForHumans(),
                'sort_order' => $article->sort_order,
                'is_active' => (bool) $article->is_active,
                'status' => $article->is_active ? 'active' : 'draft',
                'url' => $article->slug ? route('blog.show', $article->slug, false) : null,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
            'kind_counts' => $this->service->countByKind(),
            'kinds' => [
                ['value' => Article::NEWS, 'label' => 'News'],
                ['value' => Article::BLOG, 'label' => 'Blog'],
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('FRONTEND::Article/Admin/Form', [
            'article' => null,
        ]);
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('FRONTEND::Article/Admin/Form', [
            'article' => $this->formPayload($article),
        ]);
    }

    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $article = $this->service->create($this->articlePayload($request->validated()));

        MediaController::attachDraftMedia($article, $request->validated('draft_token'));
        MediaController::fillUrlFromMedia($article, 'image', \Modules\CORE\Support\MediaCollection::FEATURED);

        return to_route('article.index')->with('success', __('Article created successfully.'));
    }

    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $this->service->update($article, $this->articlePayload($request->validated()));

        MediaController::attachDraftMedia($article, $request->validated('draft_token'));
        MediaController::fillUrlFromMedia($article, 'image', \Modules\CORE\Support\MediaCollection::FEATURED);

        return to_route('article.index')->with('success', __('Article updated successfully.'));
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->service->delete($article);

        return back()->with('success', __('Article deleted successfully.'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function articlePayload(array $data): array
    {
        if (isset($data['body']) && is_string($data['body'])) {
            $data['body'] = Html::sanitize($data['body']);
        }

        $bn = $data['translations']['bn'] ?? null;
        if (is_array($bn) && isset($bn['body']) && is_string($bn['body'])) {
            $data['translations']['bn']['body'] = Html::sanitize($bn['body']);
        }

        unset($data['draft_token']);

        if (($data['status'] ?? null) === 'draft') {
            $data['is_active'] = false;
        } elseif (($data['status'] ?? null) === 'active') {
            $data['is_active'] = true;
        }
        unset($data['status']);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Article $article): array
    {
        $bn = is_array($article->translations) ? ($article->translations['bn'] ?? []) : [];

        return [
            'id' => $article->id,
            'kind' => $article->kind,
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'body' => $article->body,
            'image' => $article->image,
            'image_url' => $article->imageUrl,
            'author' => $article->author,
            'published_at' => $article->published_at?->toDateString(),
            'sort_order' => $article->sort_order,
            'is_active' => (bool) $article->is_active,
            'status' => $article->is_active ? 'active' : 'draft',
            'translations' => [
                'bn' => [
                    'title' => $bn['title'] ?? '',
                    'excerpt' => $bn['excerpt'] ?? '',
                    'body' => $bn['body'] ?? '',
                ],
            ],
            'url' => $article->slug ? route('blog.show', $article->slug, false) : null,
        ];
    }
}
