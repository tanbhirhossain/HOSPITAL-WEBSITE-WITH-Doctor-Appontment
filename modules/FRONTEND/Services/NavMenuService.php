<?php

namespace Modules\FRONTEND\Services;

use Illuminate\Support\Facades\Schema;
use Modules\DOCTOR\Models\Department;
use Modules\DOCTOR\Models\Doctor;
use Modules\FRONTEND\Models\Article;
use Modules\FRONTEND\Models\NavItem;

/**
 * Compact catalogues for the public header mega menu.
 *
 * Shared on every public Inertia response so the header can paginate
 * without a second round-trip.
 */
class NavMenuService
{
    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        if (request()->is('admin*') || request()->is('login') || request()->is('dashboard*')) {
            return ['items' => [], 'doctors' => [], 'departments' => [], 'blogs' => []];
        }

        if (! Schema::hasTable('nav_items')) {
            return $this->fallback();
        }

        $locale = app()->getLocale();

        return [
            'items' => $this->items($locale),
            'doctors' => $this->doctors(),
            'departments' => $this->departments($locale),
            'blogs' => $this->blogs($locale),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(string $locale): array
    {
        return NavItem::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (NavItem $item): array => [
                'id' => $item->id,
                'label' => $item->labelFor($locale),
                'url' => $item->url,
                'mega_type' => $item->mega_type,
                'per_page' => max(4, min(16, (int) $item->per_page ?: 8)),
                'description' => $item->descriptionFor($locale),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function doctors(): array
    {
        return Doctor::query()
            ->active()
            ->with('department:id,title')
            ->orderedByDepartment()
            ->get(['id', 'name', 'slug', 'specialty', 'profile_photo', 'department_id'])
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'url' => '/doctors/profile/'.$doctor->slug,
                'specialty' => $doctor->specialty ?: $doctor->department?->title,
                'photo' => $doctor->profile_photo,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function departments(string $locale): array
    {
        return Department::query()
            ->active()
            ->ordered()
            ->get(['id', 'title', 'slug', 'icon', 'featured_image', 'translations', 'short_description'])
            ->map(function (Department $department) use ($locale): array {
                $bn = is_array($department->translations['bn'] ?? null) ? $department->translations['bn'] : [];

                return [
                    'id' => $department->id,
                    'title' => $locale === 'bn' && filled($bn['title'] ?? null) ? (string) $bn['title'] : $department->title,
                    'url' => '/departments/'.$department->slug,
                    'icon' => $department->icon,
                    'image' => $department->featured_image,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function blogs(string $locale): array
    {
        return Article::query()
            ->ofKind(Article::BLOG)
            ->active()
            ->published()
            ->ordered()
            ->get(['id', 'title', 'slug', 'image', 'published_at', 'excerpt', 'translations'])
            ->map(function (Article $article) use ($locale): array {
                $bn = is_array($article->translations['bn'] ?? null) ? $article->translations['bn'] : [];

                return [
                    'id' => $article->id,
                    'title' => $locale === 'bn' && filled($bn['title'] ?? null) ? (string) $bn['title'] : $article->title,
                    'url' => '/blog/'.$article->slug,
                    'image' => $article->image,
                    'date' => $article->published_at?->timezone(config('app.timezone'))->format('d M Y'),
                    'excerpt' => $locale === 'bn' && filled($bn['excerpt'] ?? null)
                        ? (string) $bn['excerpt']
                        : $article->excerpt,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function fallback(): array
    {
        return [
            'items' => [],
            'doctors' => [],
            'departments' => [],
            'blogs' => [],
        ];
    }
}
