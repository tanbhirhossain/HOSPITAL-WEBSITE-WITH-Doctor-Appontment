<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\PartnerRepositoryInterface;

/** Admin CRUD for homepage corporate-client logos. */
class AdminPartnerService extends BaseService
{
    public function __construct(PartnerRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
