<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\DOCTOR\Models\PageSection;
use Modules\FRONTEND\Support\PageContent;
use Modules\FRONTEND\Support\PageCopyCatalog;

/**
 * One admin screen per public marketing page. Editors change every heading,
 * card and button the visitor sees; the Vue layout stays fixed.
 */
class AdminPageCopyController extends Controller
{
    public function edit(string $page = 'about'): Response
    {
        $pages = PageCopyCatalog::pages();

        if (! isset($pages[$page])) {
            $page = 'about';
        }

        $schema = $pages[$page]['sections'];
        $keys = array_keys($schema);

        $rows = PageSection::query()
            ->whereNull('department_id')
            ->whereIn('section_key', $keys)
            ->get()
            ->keyBy('section_key');

        $sections = [];

        foreach ($schema as $key => $meta) {
            /** @var PageSection|null $row */
            $row = $rows->get($key);
            $payload = is_array($row?->payload) ? $row->payload : [];
            $translations = is_array($row?->translations) ? $row->translations : [];

            $sections[] = [
                'id' => $row?->id,
                'section_key' => $key,
                'label' => $meta['label'],
                'fields' => $meta['fields'] ?? [],
                'item_fields' => $meta['items'] ?? [],
                'badge' => $row?->badge,
                'title' => $row?->title,
                'subtitle' => $row?->subtitle,
                'image' => $row?->image,
                'primary_button_text' => $row?->primary_button_text,
                'primary_button_url' => $row?->primary_button_url,
                'secondary_button_text' => $row?->secondary_button_text,
                'secondary_button_url' => $row?->secondary_button_url,
                'is_active' => $row ? (bool) $row->is_active : true,
                'items' => array_values($payload['items'] ?? []),
                'payload' => $payload,
                'bn' => $translations['bn'] ?? [],
            ];
        }

        return Inertia::render('FRONTEND::PageCopy/Index', [
            'page' => $page,
            'pageLabel' => $pages[$page]['label'],
            'pages' => collect($pages)->map(fn (array $item, string $key): array => [
                'key' => $key,
                'label' => $item['label'],
            ])->values()->all(),
            'sections' => $sections,
        ]);
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $schema = PageCopyCatalog::sectionsFor($page);

        abort_if($schema === [], 404);

        $validated = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.section_key' => ['required', 'string', 'max:120'],
            'sections.*.badge' => ['nullable', 'string', 'max:150'],
            'sections.*.title' => ['nullable', 'string', 'max:250'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:4000'],
            'sections.*.image' => ['nullable', 'string', 'max:500'],
            'sections.*.primary_button_text' => ['nullable', 'string', 'max:80'],
            'sections.*.primary_button_url' => ['nullable', 'string', 'max:500'],
            'sections.*.secondary_button_text' => ['nullable', 'string', 'max:80'],
            'sections.*.secondary_button_url' => ['nullable', 'string', 'max:500'],
            'sections.*.is_active' => ['nullable', 'boolean'],
            'sections.*.items' => ['nullable', 'array'],
            'sections.*.items.*.icon' => ['nullable', 'string', 'max:40'],
            'sections.*.items.*.title' => ['nullable', 'string', 'max:250'],
            'sections.*.items.*.body' => ['nullable', 'string', 'max:4000'],
            'sections.*.items.*.image' => ['nullable', 'string', 'max:500'],
            'sections.*.items.*.url' => ['nullable', 'string', 'max:500'],
            'sections.*.items.*.number' => ['nullable', 'string', 'max:20'],
            'sections.*.bn' => ['nullable', 'array'],
        ]);

        $allowed = array_keys($schema);

        foreach ($validated['sections'] as $section) {
            $key = $section['section_key'];

            if (! in_array($key, $allowed, true)) {
                continue;
            }

            $existing = PageSection::query()
                ->whereNull('department_id')
                ->where('section_key', $key)
                ->first();

            $payload = is_array($existing?->payload) ? $existing->payload : [];
            $payload['items'] = array_values($section['items'] ?? []);

            $translations = is_array($existing?->translations) ? $existing->translations : [];
            if (! empty($section['bn']) && is_array($section['bn'])) {
                $translations['bn'] = $section['bn'];
            }

            $saved = PageSection::query()->updateOrCreate(
                ['department_id' => null, 'section_key' => $key],
                [
                    'badge' => $section['badge'] ?? null,
                    'title' => $section['title'] ?: ($schema[$key]['label'] ?? $key),
                    'subtitle' => $section['subtitle'] ?? null,
                    'image' => $section['image'] ?? null,
                    'primary_button_text' => $section['primary_button_text'] ?? null,
                    'primary_button_url' => $section['primary_button_url'] ?? null,
                    'secondary_button_text' => $section['secondary_button_text'] ?? null,
                    'secondary_button_url' => $section['secondary_button_url'] ?? null,
                    'is_active' => filter_var($section['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'payload' => $payload,
                    'translations' => $translations === [] ? null : $translations,
                ],
            );

            \Modules\CORE\Http\Controllers\MediaController::fillUrlFromMedia(
                $saved,
                'image',
                \Modules\CORE\Support\MediaCollection::FEATURED,
            );
        }

        PageContent::forget();

        return back()->with('success', __('Page copy saved.'));
    }
}
