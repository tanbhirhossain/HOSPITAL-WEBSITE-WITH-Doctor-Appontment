<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Str;
use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\CentreRepositoryInterface;

class CentreService extends BaseService
{
    public function __construct(CentreRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Centres for the public listing and the related strip on a single page.
     *
     * `published()` lives on this module's repository, not on the base
     * service, so the controller's call has to be forwarded. It was calling
     * the service directly, which is why the page 500'd.
     *
     * @return array<int, array<string, mixed>>
     */
    public function published(int $limit = 12): array
    {
        return $this->repository->published($limit);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data): array
    {
        if (isset($data['title']) && blank($data['slug'] ?? null)) {
            $data['slug'] = Str::slug($data['title']);
        }

        unset($data['contents'], $data['draft_token']);

        return $data;
    }
}
