<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\EmergencyServiceRepositoryInterface;

/** Admin CRUD for the public emergency desks. */
class AdminEmergencyServiceService extends BaseService
{
    public function __construct(EmergencyServiceRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
