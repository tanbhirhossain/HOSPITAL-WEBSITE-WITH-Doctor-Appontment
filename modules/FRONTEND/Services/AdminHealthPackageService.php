<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\HealthPackageRepositoryInterface;

/**
 * Admin CRUD for homepage health packages.
 *
 * Kept separate from HomePageService, which only reads the public list.
 */
class AdminHealthPackageService extends BaseService
{
    public function __construct(HealthPackageRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
