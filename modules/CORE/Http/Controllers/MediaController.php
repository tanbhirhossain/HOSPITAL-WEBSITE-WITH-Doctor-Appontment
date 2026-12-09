<?php

namespace Modules\CORE\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\CORE\Support\MediaCollection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Uploads and deletes media for any model that uses InteractsWithMedia.
 *
 * One pair of endpoints serves every module: the browser sends the model
 * class, the record id and a collection name, and this controller resolves
 * the subject. `MEDIA_SUBJECTS` is the allow-list — a caller cannot ask to
 * attach a file to an arbitrary class by naming it in the request.
 */
class MediaController extends Controller
{
    /**
     * Models an editor is allowed to attach images to.
     *
     * @var array<string, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public const MEDIA_SUBJECTS = [
        'doctor' => \Modules\DOCTOR\Models\Doctor::class,
        'department' => \Modules\DOCTOR\Models\Department::class,
        'article' => \Modules\FRONTEND\Models\Article::class,
        'centre' => \Modules\FRONTEND\Models\Centre::class,
        'hero-slide' => \Modules\SITE\Models\HeroSlide::class,
        'care-unit' => \Modules\FRONTEND\Models\CareUnit::class,
        'care-team-member' => \Modules\FRONTEND\Models\CareTeamMember::class,
        'critical-care-page' => \Modules\FRONTEND\Models\CriticalCarePage::class,
        'seo' => \Modules\CORE\Models\SeoMetaData::class,
        'health-package' => \Modules\FRONTEND\Models\HealthPackage::class,
        'partner' => \Modules\FRONTEND\Models\Partner::class,
        'testimonial' => \Modules\FRONTEND\Models\Testimonial::class,
        'emergency-service' => \Modules\FRONTEND\Models\EmergencyService::class,
        'page-section' => \Modules\DOCTOR\Models\PageSection::class,
    ];

    public function index(Request $request): JsonResponse
    {
        $collection = (string) $request->string('collection');
        $token = (string) $request->string('draft_token');

        // A create form has no id yet, so it reads and writes its files
        // through a token instead.
        $subject = $token !== ''
            ? $request->user()
            : $this->resolveSubject($request);

        $media = $subject->getMedia($collection)
            ->when(
                $token !== '',
                fn ($items) => $items->filter(
                    fn (Media $item): bool => $item->getCustomProperty(MediaCollection::DRAFT_TOKEN) === $token,
                ),
            )
            ->map(fn (Media $media): array => self::payload($media))
            ->values();

        return response()->json(['media' => $media]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_type' => ['nullable', 'string', Rule::in(array_keys(self::MEDIA_SUBJECTS))],
            'subject_id' => ['nullable', 'integer'],
            'draft_token' => ['nullable', 'string', 'max:100'],
            'collection' => ['required', 'string', Rule::in(MediaCollection::ALL)],
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        $token = (string) ($validated['draft_token'] ?? '');
        $collection = (string) $validated['collection'];
        $target = (string) $validated['collection'];

        // Draft files park in the draft collection against the uploading
        // user, tagged with the token, until the record they belong to is
        // saved. `attachDraftMedia()` moves them across.
        if ($token !== '') {
            $subject = $request->user();
            $target = MediaCollection::DRAFT;
        } else {
            $subject = $this->resolveSubject($request);
        }

        $mediaAdder = $subject
            ->addMediaFromRequest('file')
            ->usingFileName($this->safeFileName($request));

        if ($token !== '') {
            $mediaAdder->withCustomProperties([
                MediaCollection::DRAFT_TOKEN => $token,
                'intended_collection' => $collection,
            ]);
        }

        try {
            $added = $mediaAdder->toMediaCollection($target);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'The image could not be stored. Please try a JPG or PNG under 2 MB.',
            ], 500);
        }

        return response()->json(['media' => self::payload($added)], 201);
    }

    /**
     * Move everything uploaded under a draft token onto a real record.
     *
     * Called after a create (or an update that added files to a new
     * record) so a file chosen before saving is not orphaned. Returns the
     * number of files moved, which the caller can surface.
     */
    public static function attachDraftMedia(
        HasMedia $subject,
        ?string $token,
        string $collection = MediaCollection::FEATURED,
    ): int {
        if (blank($token)) {
            return 0;
        }

        // Drafts are parked against the user who uploaded them, so the
        // subject's own morph class would match nothing here.
        $drafts = Media::query()
            ->where('collection_name', MediaCollection::DRAFT)
            ->get()
            ->filter(
                fn (Media $media): bool => $media->getCustomProperty(MediaCollection::DRAFT_TOKEN) === $token,
            );

        $moved = 0;

        foreach ($drafts as $draft) {
            $intended = $draft->getCustomProperty('intended_collection') ?: $collection;

            // Re-add from the stored file so the destination gets its own
            // conversions, then drop the parked original.
            $subject
                ->addMedia($draft->getPath())
                ->usingFileName($draft->file_name)
                ->preservingOriginal()
                ->toMediaCollection($intended);

            $draft->delete();
            $moved += 1;
        }

        return $moved;
    }

    /**
     * Copy the first file in a collection onto a string column the public
     * site already reads (featured_image, og_image, …).
     */
    public static function fillUrlFromMedia(HasMedia $subject, string $attribute, string $collection): void
    {
        if (! $subject instanceof \Illuminate\Database\Eloquent\Model) {
            return;
        }

        $url = $subject->fresh()?->getFirstMediaUrl($collection);

        if (is_string($url) && $url !== '') {
            $subject->forceFill([$attribute => $url])->save();
        }
    }

    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json(status: 204);
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(Media $media): array
    {
        $url = $media->getUrl();
        $thumb = $url;

        try {
            if ($media->hasGeneratedConversion('thumb')) {
                $thumb = $media->getUrl('thumb');
            }
        } catch (\Throwable) {
            // A missing conversion must not fail the upload response.
        }

        return [
            'id' => $media->id,
            'uuid' => (string) $media->uuid,
            'name' => $media->name,
            'file_name' => $media->file_name,
            'collection_name' => $media->collection_name,
            'mime_type' => $media->mime_type,
            'size' => $media->size,
            'url' => $url,
            'thumb' => $thumb,
            'order' => $media->order_column,
        ];
    }

    private function resolveSubject(Request $request): \Illuminate\Database\Eloquent\Model
    {
        $validated = $request->validate([
            'subject_type' => ['required', 'string', Rule::in(array_keys(self::MEDIA_SUBJECTS))],
            'subject_id' => ['required', 'integer'],
        ]);

        $class = self::MEDIA_SUBJECTS[(string) $validated['subject_type']];

        return $class::query()->findOrFail((int) $validated['subject_id']);
    }

    /**
     * `addMediaFromRequest` keeps the browser-supplied name, which means a
     * file called `); drop table` or one with a path separator in it lands
     * on the disk as-is. Strip it back to something safe.
     */
    private function safeFileName(Request $request): string
    {
        $original = (string) $request->file('file')?->getClientOriginalName();
        $base = pathinfo($original, PATHINFO_FILENAME);
        $extension = $request->file('file')?->extension() ?: 'bin';

        return \Illuminate\Support\Str::slug($base).'.'.$extension;
    }
}
