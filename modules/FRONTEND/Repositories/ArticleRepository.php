<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\ArticleRepositoryInterface;
use Modules\FRONTEND\Models\Article;

class ArticleRepository extends BaseRepository implements ArticleRepositoryInterface
{
    /** @var class-string<Article> */
    protected string $modelClass = Article::class;

    protected array $searchable = ['title', 'slug', 'excerpt', 'author'];

    protected array $sortable = ['id', 'title', 'kind', 'published_at', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'kind' => 'kind',
        'is_active' => 'is_active',
    ];

    public function countByKind(): array
    {
        return Article::query()
            ->selectRaw('kind, count(*) as aggregate')
            ->groupBy('kind')
            ->pluck('aggregate', 'kind')
            ->mapWithKeys(fn (mixed $count, string $kind): array => [$kind => (int) $count])
            ->all();
    }
}
