<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Collection;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\DepartmentCategory;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\Symptom;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Models\Centre;
use Modules\FRONTEND\Models\DepartmentContent;
use Modules\FRONTEND\Services\Concerns\ReadsContent;
use Modules\FRONTEND\Support\DepartmentPresenter;
use Modules\FRONTEND\Support\DoctorPresenter;
use Modules\FRONTEND\Support\PageContent;

/**
 * Data for the public department listing and each department's own page.
 */
class DepartmentPageService
{
    use ReadsContent;

    /**
     * @return array<string, mixed>
     */
    public function index(): array
    {
        return [
            'sections' => [
                // `departments_hero` is this page's own banner; the plain
                // `departments` key belongs to the homepage block.
                'hero' => PageContent::section('departments_hero'),
                'what_brings_you_here' => PageContent::section('what_brings_you_here'),
                'department_search' => PageContent::section('department_search'),
                'all_departments' => PageContent::section('all_departments'),
                'centres' => PageContent::section('centres'),
                'urgent_care' => PageContent::section('urgent_care'),
                'bottom_cta' => PageContent::section('bottom_cta'),
            ],
            'symptoms' => $this->symptoms(),
            'categories' => $this->categories(),
            'departments' => $this->departments(),
            'popular' => $this->popularSearches(),
            // The "centres of excellence" strip reuses the FRONTEND module's
            // centres list rather than duplicating it per page.
            'centres' => $this->centres(),
            'contact' => $this->contact(),
        ];
    }

    /**
     * A single department page, or null when the slug does not resolve.
     *
     * @return array<string, mixed>|null
     */
    public function single(string $slug): ?array
    {
        $department = $this->query(
            Department::class,
            fn ($q) => $q
                ->with(['category', 'symptoms'])
                ->withCount('doctors')
                ->active()
                ->where('slug', $slug),
        )->first();

        if ($department === null) {
            return null;
        }

        $doctors = $this->query(
            Doctor::class,
            fn ($q) => $q
                ->with('department')
                ->withCount(['expertises', 'schedules'])
                ->active()
                ->where('department_id', $department->id)
                ->orderByDesc('is_featured')
                ->orderBy('name'),
        );

        return [
            'department' => DepartmentPresenter::make($department, detailed: true),
            'doctors' => DoctorPresenter::collection($doctors),
            // Published per-department bullet lists. Only some departments
            // have them; the page renders each block conditionally and the
            // copy falls back rather than inventing entries.
            'services' => $this->content($department->id, DepartmentContent::SERVICE),
            'conditions' => $this->content($department->id, DepartmentContent::CONDITION),
            'technology' => $this->content($department->id, DepartmentContent::TECHNOLOGY),
            'packages' => $this->content($department->id, DepartmentContent::PACKAGE),
            'faqs' => $this->content($department->id, DepartmentContent::FAQ),
            'related' => $this->related($department),
            'centres' => $this->centres(),
            'articles' => $this->articlesFor($department),
            'contact' => $this->contact(),
            'sections' => PageContent::sections($department->id),
        ];
    }

    /**
     * One type of bullet list for a department: services, treated
     * conditions, packages, or FAQ entries (where `body` is the answer).
     *
     * @return array<int, array{title: string, body: string|null}>
     */
    public function content(int $departmentId, string $type): array
    {
        return $this->query(
            DepartmentContent::class,
            fn ($q) => $q
                ->where('department_id', $departmentId)
                ->ofType($type)
                ->active()
                ->ordered(),
        )
            ->map(fn (DepartmentContent $row): array => [
                'title' => \Modules\FRONTEND\Support\Localized::pick($row->title, $row->translations, 'title'),
                'body' => \Modules\FRONTEND\Support\Localized::pick($row->body, $row->translations, 'body'),
            ])
            ->values()
            ->all();
    }

    /**
     * Sibling departments, preferring others in the same category so the
     * suggestions stay clinically relevant.
     *
     * @return array<int, array<string, mixed>>
     */
    public function related(Department $department, int $limit = 3): array
    {
        $siblings = $this->departmentsCollection()
            ->reject(fn (Department $other): bool => $other->id === $department->id);

        $sameCategory = $siblings->filter(
            fn (Department $other): bool => $other->department_category_id === $department->department_category_id,
        );

        $ordered = $sameCategory->isEmpty() ? $siblings : $sameCategory->merge($siblings);

        return DepartmentPresenter::collection($ordered->take($limit)->values());
    }

    /**
     * Centres shown in the "focused expertise" strip.
     *
     * Was capped at 3, which silently hid half the seeded centres. The
     * strip is a vertical stack in the design, so every active centre is
     * returned and the page renders what the admin has published.
     *
     * @return array<int, array<string, mixed>>
     */
    public function centres(int $limit = 12): array
    {
        return $this->all(Centre::class, null, $limit)
            ->map(fn (Centre $centre): array => [
                'id' => $centre->id,
                'title' => $centre->title,
                'description' => $centre->description,
                'image' => $centre->image,
                'link_url' => $centre->link_url,
                'link_label' => $centre->link_label ?? 'Explore',
            ])
            ->values()
            ->all();
    }

    /**
     * "What brings you here?" tiles — the DOCTOR module's symptom list.
     *
     * @return array<int, array<string, mixed>>
     */
    public function symptoms(): array
    {
        return $this->query(
            Symptom::class,
            fn ($q) => $q->active()->orderBy('sort_order'),
        )
            ->map(fn (Symptom $symptom): array => [
                'id' => $symptom->id,
                'title' => $symptom->title,
                'icon' => $symptom->icon ?? 'stethoscope',
                'url' => $symptom->link_url,
            ])
            ->values()
            ->all();
    }

    /**
     * Category tabs, derived from the departments that actually exist so a
     * tab is never shown for a category with nothing behind it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function categories(): array
    {
        // Read the *presented* departments, not departmentsCollection():
        // these are arrays with a 'category' key, whereas the collection
        // yields Department models (array-typed access would fatal).
        return Collection::make($this->departments())
            ->map(fn (array $department): ?array => $department['category'])
            ->filter()
            ->unique('id')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function departments(): array
    {
        return DepartmentPresenter::collection($this->departmentsCollection());
    }

    /**
     * @return Collection<int, Department>
     */
    private function departmentsCollection(): Collection
    {
        return $this->query(
            Department::class,
            fn ($q) => $q
                ->with('category')
                ->withCount('doctors')
                ->active()
                ->ordered(),
        );
    }

    /**
     * Shortcut search chips under the specialty search box.
     *
     * @return array<int, string>
     */
    public function popularSearches(): array
    {
        return $this->query(
            Department::class,
            fn ($q) => $q->active()->popular()->ordered()->limit(6),
        )
            ->pluck('title')
            ->values()
            ->all();
    }

    /**
     * Fallback list used by the 404 page so a visitor can recover.
     *
     * @return array<int, array<string, mixed>>
     */
    public function suggestions(): array
    {
        return DepartmentPresenter::collection(
            $this->query(
                Department::class,
                fn ($q) => $q->with('category')->withCount('doctors')->active()->ordered()->limit(6),
            ),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allCategories(): array
    {
        return $this->query(
            DepartmentCategory::class,
            fn ($q) => $q->active()->orderBy('sort_order'),
        )
            ->map(fn (DepartmentCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * Hospital contact used by the listing emergency strip and the
     * department "where you'll receive care" block. Missing fields stay
     * empty rather than rendering dump placeholders.
     *
     * @return array<string, mixed>
     */
    public function contact(): array
    {
        return [
            'hospital' => (string) PageContent::setting('site.name', 'AMZ Hospital Ltd.'),
            'hotline' => (string) PageContent::setting('hotline.number', PageContent::setting('hotline', '10699')),
            'address' => (string) PageContent::setting('address', 'Dhaka, Bangladesh'),
            'hours' => PageContent::setting('opening_hours'),
            'map_embed' => PageContent::setting('map.embed_url'),
        ];
    }

    /**
     * Patient-education cards on a department page. Prefer posts tagged
     * with this department's name; fill remaining slots from the library
     * rather than inventing titles.
     *
     * @return array<int, array<string, mixed>>
     */
    public function articlesFor(Department $department, int $limit = 3): array
    {
        $matched = $this->query(
            Article::class,
            fn ($q) => $q
                ->active()
                ->published()
                ->ofKind(Article::BLOG)
                ->standard()
                ->where('category', $department->title)
                ->ordered()
                ->limit($limit),
        );

        if ($matched->count() < $limit) {
            $exclude = $matched->pluck('id');
            $fill = $this->query(
                Article::class,
                fn ($q) => $q
                    ->active()
                    ->published()
                    ->ofKind(Article::BLOG)
                    ->standard()
                    ->when($exclude->isNotEmpty(), fn ($inner) => $inner->whereNotIn('id', $exclude))
                    ->ordered()
                    ->limit($limit - $matched->count()),
            );
            $matched = $matched->concat($fill);
        }

        return $matched
            ->map(function (Article $article): array {
                $words = str_word_count(trim((string) $article->body));

                return [
                    'id' => $article->id,
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'image' => $article->imageUrl ?: $article->image,
                    'category' => $article->category,
                    'url' => route('blog.show', ['slug' => $article->slug], false),
                    'read_minutes' => max(1, (int) ceil($words / 200)),
                ];
            })
            ->values()
            ->all();
    }
}
