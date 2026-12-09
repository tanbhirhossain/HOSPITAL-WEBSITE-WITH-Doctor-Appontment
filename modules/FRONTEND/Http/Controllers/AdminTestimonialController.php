<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CORE\Http\Controllers\MediaController;
use Modules\CORE\Support\MediaCollection;
use Modules\FRONTEND\Models\Testimonial;
use Modules\FRONTEND\Requests\Testimonial\IndexTestimonialRequest;
use Modules\FRONTEND\Requests\Testimonial\StoreTestimonialRequest;
use Modules\FRONTEND\Requests\Testimonial\UpdateTestimonialRequest;
use Modules\FRONTEND\Services\AdminTestimonialService;

/** Admin CRUD for homepage patient stories. */
class AdminTestimonialController extends Controller
{
    public function __construct(
        private readonly AdminTestimonialService $service,
    ) {}

    public function index(IndexTestimonialRequest $request): Response
    {
        $paginator = $this->service->paginate($this->service->dataTableQuery($request, 'sort_order', 'asc'));

        return Inertia::render('FRONTEND::Testimonial/Admin/Index', [
            'testimonials' => $this->service->toDataTable($paginator, fn (Testimonial $testimonial): array => [
                'id' => $testimonial->id,
                'patient_name' => $testimonial->patient_name,
                'role' => $testimonial->role,
                'quote' => Str::limit((string) $testimonial->quote, 80),
                'rating' => (int) $testimonial->rating,
                'photo' => $testimonial->photo,
                'sort_order' => $testimonial->sort_order,
                'is_active' => (bool) $testimonial->is_active,
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
        ]);
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $testimonial = $this->service->create($data);
        MediaController::attachDraftMedia($testimonial, $token, MediaCollection::PHOTO);
        MediaController::fillUrlFromMedia($testimonial, 'photo', MediaCollection::PHOTO);

        return back()->with('success', __('Patient story created.'));
    }

    public function update(UpdateTestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validated();
        $token = $data['draft_token'] ?? null;
        unset($data['draft_token']);

        $this->service->update($testimonial, $data);
        MediaController::attachDraftMedia($testimonial, $token, MediaCollection::PHOTO);
        MediaController::fillUrlFromMedia($testimonial, 'photo', MediaCollection::PHOTO);

        return back()->with('success', __('Patient story updated.'));
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->service->delete($testimonial);

        return back()->with('success', __('Patient story deleted.'));
    }
}
