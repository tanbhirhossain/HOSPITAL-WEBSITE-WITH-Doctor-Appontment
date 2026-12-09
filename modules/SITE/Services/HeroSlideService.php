<?php

namespace Modules\SITE\Services;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Services\BaseService;
use Modules\SITE\Interfaces\HeroSlideRepositoryInterface;

class HeroSlideService extends BaseService
{
    public function __construct(HeroSlideRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Slides for the homepage carousel. Returns an empty collection when
     * the table is absent so a fresh install renders the hero copy
     * without its backdrop rather than throwing.
     *
     * @return Collection<int, \Modules\SITE\Models\HeroSlide>
     */
    public function forDisplay(): Collection
    {
        try {
            return $this->repository->activeOrdered();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** Slides are appended, so a new one lands last in the rotation. */
    public function nextSortOrder(): int
    {
        return (int) (($this->repository->activeOrdered()->max('sort_order') ?? -1) + 1);
    }
}
