<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\CriticalCareContent;
use Modules\FRONTEND\Support\PageContent;

/**
 * Site-wide search used by the navbar overlay and the /search results page.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): Response|JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $results = $q === '' ? [] : $this->results($q);

        if ($request->wantsJson()) {
            return response()->json([
                'q' => $q,
                'results' => $results,
            ]);
        }

        return Inertia::render('FRONTEND::Search', [
            'q' => $q,
            'results' => $results,
        ]);
    }

    /**
     * @return array<int, array{type: string, title: string, subtitle: ?string, url: string}>
     */
    private function results(string $q): array
    {
        $like = '%'.$q.'%';
        $out = [];

        if (PageContent::tableReady('doctors')) {
            Doctor::query()->active()->where('name', 'like', $like)->orderBy('name')->limit(6)->get()
                ->each(function (Doctor $doctor) use (&$out): void {
                    $out[] = [
                        'type' => 'doctor',
                        'title' => $doctor->name,
                        'subtitle' => $doctor->qualification ?: $doctor->specialty,
                        'url' => $doctor->slug ? route('doctor-profile', $doctor->slug, false) : '/find-doctor',
                    ];
                });
        }

        if (PageContent::tableReady('departments')) {
            Department::query()->active()->where('title', 'like', $like)->orderBy('title')->limit(5)->get()
                ->each(function (Department $department) use (&$out): void {
                    $out[] = [
                        'type' => 'department',
                        'title' => $department->title,
                        'subtitle' => __('Department'),
                        'url' => $department->slug ? route('departments.single', $department->slug, false) : '/departments',
                    ];
                });
        }

        if (PageContent::tableReady('centres')) {
            Centre::query()->active()->where('title', 'like', $like)->ordered()->limit(5)->get()
                ->each(function (Centre $centre) use (&$out): void {
                    $out[] = [
                        'type' => 'centre',
                        'title' => $centre->title,
                        'subtitle' => $centre->description,
                        'url' => $centre->slug ? route('centres.show', $centre->slug, false) : '/centers-of-excellence',
                    ];
                });
        }

        if (PageContent::tableReady('critical_care_contents')) {
            CriticalCareContent::query()
                ->ofType(CriticalCareContent::LEVEL)
                ->active()
                ->where('title', 'like', $like)
                ->ordered()
                ->limit(4)
                ->get()
                ->each(function (CriticalCareContent $unit) use (&$out): void {
                    $out[] = [
                        'type' => 'critical-care',
                        'title' => $unit->title,
                        'subtitle' => $unit->lead,
                        'url' => $unit->slug
                            ? route('critical-care.show', $unit->slug, false)
                            : '/critical-care',
                    ];
                });
        }

        if (PageContent::tableReady('articles')) {
            Article::query()->active()->where('title', 'like', $like)->orderByDesc('published_at')->limit(4)->get()
                ->each(function (Article $article) use (&$out): void {
                    $out[] = [
                        'type' => 'article',
                        'title' => $article->title,
                        'subtitle' => $article->excerpt,
                        'url' => $article->slug ? route('blog.show', $article->slug, false) : '/blogs',
                    ];
                });
        }

        return $out;
    }
}
