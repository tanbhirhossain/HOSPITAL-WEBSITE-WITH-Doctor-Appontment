<?php

namespace Modules\SITE\Services;

use Illuminate\Support\Collection;
use Modules\CORE\Support\Services\BaseService;
use Modules\SITE\Interfaces\SocialLinkRepositoryInterface;
use Modules\SITE\Models\SocialLink;

class SocialLinkService extends BaseService
{
    public function __construct(SocialLinkRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /**
     * Active links for the footer. Empty when the table is absent, so a
     * fresh install simply shows no social row instead of 500ing.
     *
     * @return Collection<int, SocialLink>
     */
    public function forDisplay(): Collection
    {
        try {
            return $this->repository->activeOrdered();
        } catch (\Throwable) {
            return collect();
        }
    }

    /** @return array<int, string> */
    public function availablePlatforms(?int $exceptId = null): array
    {
        $taken = $this->repository->takenPlatforms($exceptId);

        return array_values(array_diff(array_keys(SocialLink::PLATFORMS), $taken));
    }
}
