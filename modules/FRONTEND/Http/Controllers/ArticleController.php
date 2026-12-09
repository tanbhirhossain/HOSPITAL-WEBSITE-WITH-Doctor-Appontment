<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Services\ArticleService;

/**
 * Public news and blog pages. Both lists share the `articles` table and
 * are separated by the `kind` column.
 */
class ArticleController extends Controller
{
    public function __construct(private readonly ArticleService $service)
    {
    }

    public function news(): Response
    {
        return Inertia::render('FRONTEND::Article/Index', array_merge(
            $this->service->index(Article::NEWS),
            ['heading' => 'AMZ News And Media'],
        ));
    }

    public function blogs(): Response
    {
        return Inertia::render('FRONTEND::Article/Blogs', $this->service->library());
    }

    public function show(Request $request, string $slug): Response|\Symfony\Component\HttpFoundation\Response
    {
        $data = $this->service->show($slug);

        if ($data === null) {
            return Inertia::render('FRONTEND::Article/Show', [
                'article' => null,
                'related' => [],
                'sidebar' => [],
            ])->toResponse($request)->setStatusCode(404);
        }

        return Inertia::render('FRONTEND::Article/Show', $data);
    }
}
