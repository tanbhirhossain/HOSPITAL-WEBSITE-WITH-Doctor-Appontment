<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Services\DepartmentPageService;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class FrontDepartmentController extends Controller
{
    public function __construct(private readonly DepartmentPageService $service)
    {
    }

    /** Department listing with the "what brings you here" symptom tiles. */
    public function index(): Response
    {
        return Inertia::render('FRONTEND::Department/Department', $this->service->index());
    }

    /** A single department: its own copy, its doctors and its symptoms. */
    public function single(Request $request, string $slug): Response|HttpResponse
    {
        $data = $this->service->single($slug);

        if ($data === null) {
            return Inertia::render('FRONTEND::Department/Single', [
                'department' => null,
                'doctors' => [],
                'sections' => [],
                'suggestions' => $this->service->suggestions(),
                'articles' => [],
                'contact' => $this->service->contact(),
            ])->toResponse($request)->setStatusCode(404);
        }

        return Inertia::render('FRONTEND::Department/Single', $data);
    }
}
