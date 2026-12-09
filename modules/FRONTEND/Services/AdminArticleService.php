<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Str;
use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\ArticleRepositoryInterface;

/**
 * Admin-side CRUD service for news and blog posts.
 *
 * Deliberately not `ArticleService`: that class already exists and serves
 * the public listing and detail pages, which read through PageContent and
 * must keep working if the articles table is unavailable.
 */
class AdminArticleService extends BaseService
{
    public function __construct(ArticleRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Row counts per kind for the summary chips on the listing.
     *
     * @return array<string, int>
     */
    public function countByKind(): array
    {
        return $this->repository->countByKind();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data): array
    {
        // Slugs are unique per kind, so an empty slug falls back to the title.
        if (isset($data['title']) && blank($data['slug'] ?? null)) {
            $data['slug'] = Str::slug($data['title']);
        }

        return $data;
    }
}
