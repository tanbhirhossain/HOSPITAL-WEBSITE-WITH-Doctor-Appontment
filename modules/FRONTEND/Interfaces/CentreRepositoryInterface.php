<?php

namespace Modules\FRONTEND\Interfaces;

use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface CentreRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Active centres in display order, for the public listing page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function published(int $limit = 12): array;
}
