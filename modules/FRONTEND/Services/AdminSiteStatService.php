<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\SiteStatRepositoryInterface;

/** Admin CRUD for the homepage statistics band. */
class AdminSiteStatService extends BaseService
{
    public function __construct(SiteStatRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
