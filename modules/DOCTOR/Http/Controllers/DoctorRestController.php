<?php

namespace Modules\DOCTOR\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Modules\CORE\Support\Http\Requests\DataTableRequest;
use Modules\DOCTOR\Models\DoctorRest;
use Modules\DOCTOR\Requests\DoctorRest\StoreDoctorRestRequest;
use Modules\DOCTOR\Requests\DoctorRest\UpdateDoctorRestRequest;
use Modules\DOCTOR\Services\DoctorRestService;

/**
 * Admin screen for periods a doctor is not consulting.
 *
 * Kept separate from schedules on purpose: a schedule says when a doctor
 * normally works, an absence says when they do not, and the two are
 * edited on different rhythms by different people.
 */
class DoctorRestController extends Controller
{
    public function __construct(
        private readonly DoctorRestService $service,
    ) {}

    public function index(DataTableRequest $request): Response
    {
        $paginator = $this->service->paginate(
            $this->service->dataTableQuery($request, 'start_date', 'desc'),
        );

        return Inertia::render('DOCTOR::DoctorRest/Index', [
            'rests' => $this->service->toDataTable($paginator, fn (DoctorRest $rest): array => [
                'id' => $rest->id,
                'doctor_id' => $rest->doctor_id,
                'doctor_name' => $rest->doctor?->name,
                'start_date' => $rest->start_date?->toDateString(),
                'end_date' => $rest->end_date?->toDateString(),
                'period' => $rest->period,
                'type' => $rest->type,
                'type_label' => $rest->type_label,
                'reason' => $rest->reason,
                'length_in_days' => $rest->lengthInDays(),
                'is_open_ended' => $rest->end_date === null,
                'is_active' => (bool) $rest->is_active,
                'created_at' => $rest->created_at?->toISOString(),
                'created_at_human' => $rest->created_at?->diffForHumans(),
            ]),
            'filters' => $request->filters(),
            'query' => $request->queryState(),
            'doctorOptions' => collect($this->service->doctorOptions())
                ->map(fn (string $name, int $id): array => ['value' => $id, 'label' => $name])
                ->values()
                ->all(),
            'typeOptions' => collect($this->service->typeOptions())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ]);
    }

    public function store(StoreDoctorRestRequest $request): RedirectResponse
    {
        try {
            $this->service->create($request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('Time off recorded. Those dates are now closed for booking.'));
    }

    public function update(UpdateDoctorRestRequest $request, DoctorRest $rest): RedirectResponse
    {
        try {
            $this->service->update($rest, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('Time off updated.'));
    }

    public function destroy(DoctorRest $rest): RedirectResponse
    {
        $this->service->delete($rest);

        return back()->with('success', __('Time off removed. Those dates are bookable again.'));
    }
}
