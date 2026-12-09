<?php

namespace Modules\SITE\Interfaces;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface HeroSlideRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Active slides in display order, for the homepage rotation.
     *
     * @return Collection<int, \Modules\SITE\Models\HeroSlide>
     */
    public function activeOrdered(): Collection;
}
