<?php

namespace Modules\FRONTEND\Services;

use Modules\CORE\Support\Services\BaseService;
use Modules\FRONTEND\Interfaces\TestimonialRepositoryInterface;

/** Admin CRUD for homepage patient stories. */
class AdminTestimonialService extends BaseService
{
    public function __construct(TestimonialRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }
}
