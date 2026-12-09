<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\NavItemRepositoryInterface;

/** Admin CRUD for the public header menu. */
class AdminNavItemService extends BaseService
{
    public function __construct(NavItemRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
