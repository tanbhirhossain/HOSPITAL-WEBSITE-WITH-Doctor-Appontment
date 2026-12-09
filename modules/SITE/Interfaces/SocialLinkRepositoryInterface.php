<?php

namespace Modules\SITE\Interfaces;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface SocialLinkRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Active links in display order, for the footer.
     *
     * @return Collection<int, \Modules\SITE\Models\SocialLink>
     */
    public function activeOrdered(): Collection;

    /** @return array<int, string> */
    public function takenPlatforms(?int $exceptId = null): array;
}
