<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Services\HomePageService;

class HomePageController extends Controller
{
    public function __construct(private readonly HomePageService $service)
    {
    }

    /**
     * The homepage. Every block is resolved from the database by
     * HomePageService; nothing is hard-coded in the Vue page.
     */
    public function index(): Response
    {
        return Inertia::render('FRONTEND::Index', $this->service->build());
    }
}
