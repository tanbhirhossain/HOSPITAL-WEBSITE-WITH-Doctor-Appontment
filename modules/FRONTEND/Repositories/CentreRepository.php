<?php

namespace Modules\FRONTEND\Repositories;

use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\FRONTEND\Interfaces\CentreRepositoryInterface;
use Modules\FRONTEND\Models\Centre;

class CentreRepository extends BaseRepository implements CentreRepositoryInterface
{
    /** @var class-string<Centre> */
    protected string $modelClass = Centre::class;

    protected array $searchable = ['title', 'slug', 'description'];

    protected array $sortable = ['id', 'title', 'sort_order', 'is_active', 'created_at'];

    protected array $filterable = [
        'is_active' => 'is_active',
    ];

    public function published(int $limit = 12): array
    {
        return Centre::query()
            ->active()
            ->ordered()
            ->limit($limit)
            ->get()
            ->map(function (Centre $centre): array {
                $title = \Modules\FRONTEND\Support\Localized::pick($centre->title, $centre->translations, 'title');
                $description = \Modules\FRONTEND\Support\Localized::pick($centre->description, $centre->translations, 'description');

                return [
                    'id' => $centre->id,
                    'title' => $title,
                    // `card_line` is the hub wording; `description` stays the
                    // longer paragraph used on the centre's own page.
                    'card_line' => is_array($centre->payload) ? ($centre->payload['card_line'] ?? null) : null,
                    'slug' => $centre->slug,
                    'description' => $description,
                    'image' => $centre->imageUrl ?: $centre->image,
                    'link_url' => $centre->link_url,
                    'link_label' => \Modules\FRONTEND\Support\Localized::pick($centre->link_label, $centre->translations, 'link_label'),
                    'url' => $centre->slug ? route('centres.show', $centre->slug, false) : null,
                ];
            })
            ->all();
    }
}
