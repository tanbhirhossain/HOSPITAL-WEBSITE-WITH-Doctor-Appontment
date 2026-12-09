<?php

namespace Modules\SITE\Repositories;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\SITE\Interfaces\HeroSlideRepositoryInterface;
use Modules\SITE\Models\HeroSlide;

class HeroSlideRepository extends BaseRepository implements HeroSlideRepositoryInterface
{
    /** @var class-string<HeroSlide> */
    protected string $modelClass = HeroSlide::class;

    protected array $searchable = ['title', 'alt_text'];

    protected array $sortable = ['id', 'title', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = ['is_active' => 'is_active'];

    public function activeOrdered(): Collection
    {
        return HeroSlide::query()->active()->ordered()->get();
    }
}
