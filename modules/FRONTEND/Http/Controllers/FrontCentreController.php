<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\DepartmentContent;
use Modules\FRONTEND\Services\CentreService;
use Modules\FRONTEND\Services\DepartmentPageService;
use Modules\FRONTEND\Support\DoctorPresenter;
use Modules\FRONTEND\Support\Localized;
use Modules\FRONTEND\Support\PageContent;
use Modules\FRONTEND\Models\CentreContent;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The public Centres of Excellence pages: a listing and one page per
 * centre. Layout is Figma/PDF chrome; rows come from published centres
 * and any department a centre already links to.
 */
class FrontCentreController extends Controller
{
    public function __construct(
        private readonly CentreService $service,
        private readonly DepartmentPageService $departments,
    ) {}

    public function index(): Response
    {
        $centres = $this->service->published();
        $featuredDepartment = $this->departmentFromLink($centres[0]['link_url'] ?? null);

        return Inertia::render('FRONTEND::Centre/Centres', [
            'centres' => $centres,
            'doctors' => $this->specialists(null, 4),
            'services' => $featuredDepartment
                ? $this->departments->content($featuredDepartment->id, DepartmentContent::SERVICE)
                : [],
            'contact' => $this->departments->contact(),
            'copy' => PageContent::copy('centres'),
        ]);
    }

    public function show(Request $request, string $slug): Response|HttpResponse
    {
        $centre = Centre::query()
            ->active()
            ->where('slug', $slug)
            ->first();

        if (! $centre) {
            return Inertia::render('FRONTEND::Centre/Single', [
                'centre' => null,
                'others' => $this->service->published(6),
                'doctors' => [],
                'services' => [],
                'conditions' => [],
                'identity' => [],
                'faqs' => [],
                'department' => null,
                'contact' => $this->departments->contact(),
                'copy' => PageContent::copy('centres_single'),
            ])->toResponse($request)->setStatusCode(404);
        }

        $department = $this->departmentFromLink($centre->link_url);
        $copy = PageContent::copy('centres_single');
        $payload = Localized::merge(
            is_array($centre->payload) ? $centre->payload : [],
            $centre->translations,
        );
        foreach ($payload as $key => $section) {
            if (is_array($section) && ! in_array($key, ['title', 'description', 'body', 'link_label'], true)) {
                $copy[$key] = array_replace_recursive($copy[$key] ?? [], $section);
            }
        }
        $own = $this->centreBlocks($centre);

        return Inertia::render('FRONTEND::Centre/Single', [
            'centre' => [
                'id' => $centre->id,
                'title' => Localized::pick($centre->title, $centre->translations, 'title'),
                'slug' => $centre->slug,
                'description' => Localized::pick($centre->description, $centre->translations, 'description'),
                'body' => Localized::pick($centre->body, $centre->translations, 'body'),
                'image' => $centre->imageUrl ?: $centre->image,
                'link_url' => $centre->link_url,
                'link_label' => Localized::pick($centre->link_label, $centre->translations, 'link_label'),
                'url' => $centre->slug ? route('centres.show', $centre->slug, false) : null,
                // The centre's hero sub-line lives in the row's payload so the
                // same `description` keeps working in lists and meta tags.
                'subline' => is_array($centre->payload) ? ($centre->payload['subline'] ?? null) : null,
            ],
            'identity' => $own['identity'],
            'faqs' => $own['faq'],
            'others' => $this->service->published(6),
            'doctors' => $this->specialists($department?->id, 8),
            'services' => $own['service'] !== []
                ? $own['service']
                : ($department ? $this->departments->content($department->id, DepartmentContent::SERVICE) : []),
            'conditions' => $own['need'] !== []
                ? $own['need']
                : ($department ? $this->departments->content($department->id, DepartmentContent::CONDITION) : []),
            'department' => $department ? [
                'id' => $department->id,
                'name' => $department->title,
                'slug' => $department->slug,
                'url' => route('departments.single', $department->slug, false),
            ] : null,
            'contact' => $this->departments->contact(),
            'copy' => $copy,
        ]);
    }

    /**
     * @return array{identity: array<int, array<string, mixed>>, need: array<int, array<string, mixed>>, service: array<int, array<string, mixed>>, faq: array<int, array<string, mixed>>}
     */
    private function centreBlocks(Centre $centre): array
    {
        $out = ['identity' => [], 'need' => [], 'service' => [], 'faq' => []];

        if (! PageContent::tableReady('centre_contents')) {
            return $out;
        }

        $rows = CentreContent::query()
            ->where('centre_id', $centre->id)
            ->active()
            ->ordered()
            ->get();

        foreach ($rows as $row) {
            $type = $row->type;
            if (! isset($out[$type])) {
                continue;
            }
            $out[$type][] = [
                'title' => Localized::pick($row->title, $row->translations, 'title'),
                'body' => Localized::pick($row->body, $row->translations, 'body'),
                'icon' => $row->icon,
                'image' => $row->image,
            ];
        }

        return $out;
    }

    /**
     * Centres may point at a department via `link_url`. When they do,
     * specialists and services on the public page come from that row —
     * no extra repository method required.
     */
    private function departmentFromLink(?string $url): ?Department
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        if (! preg_match('#/departments/([^/]+)#', $path, $matches)) {
            return null;
        }

        return Department::query()
            ->active()
            ->where('slug', $matches[1])
            ->first();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function specialists(?int $departmentId, int $limit): array
    {
        $doctors = Doctor::query()
            ->with('department')
            ->active()
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return DoctorPresenter::collection($doctors);
    }
}
