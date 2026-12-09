<?php

namespace Modules\FRONTEND\Interfaces;

use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface ArticleRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Row counts per kind, for the summary chips on the admin listing.
     *
     * @return array<string, int>
     */
    public function countByKind(): array;
}
