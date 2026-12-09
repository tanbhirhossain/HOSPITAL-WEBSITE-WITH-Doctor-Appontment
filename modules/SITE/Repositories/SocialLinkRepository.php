<?php

namespace Modules\SITE\Repositories;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\SITE\Interfaces\SocialLinkRepositoryInterface;
use Modules\SITE\Models\SocialLink;

class SocialLinkRepository extends BaseRepository implements SocialLinkRepositoryInterface
{
    /** @var class-string<SocialLink> */
    protected string $modelClass = SocialLink::class;

    protected array $searchable = ['platform', 'label', 'url'];

    protected array $sortable = ['id', 'platform', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active' => 'is_active', 'platform' => 'platform'];

    public function activeOrdered(): Collection
    {
        return SocialLink::query()->active()->ordered()->get();
    }

    public function takenPlatforms(?int $exceptId = null): array
    {
        return SocialLink::query()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->pluck('platform')
            ->all();
    }
}
