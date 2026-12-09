<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Requests\Appointment\ConfirmAppointmentRequest;
use Modules\APPOINTMENT\Requests\Appointment\IndexAppointmentRequest;
use Modules\APPOINTMENT\Requests\Appointment\RejectAppointmentRequest;
use Modules\APPOINTMENT\Requests\Appointment\StoreAppointmentRequest;
use Modules\APPOINTMENT\Services\AppointmentService;
use Modules\APPOINTMENT\Support\AppointmentFormOptions;
use Modules\APPOINTMENT\Support\AppointmentPresenter;

/**
 * Hospital-side management of bookings.
 *
 * A thin HTTP adapter: it validates, delegates, and translates an outcome
 * into a redirect. Row shaping lives in AppointmentPresenter and the
 * dropdown lists in AppointmentFormOptions, so nothing here builds data.
 *
 * Most of this moves an appointment between states. `create`/`store` are
 * the exception: they let staff book on behalf of someone who phoned in
 * or walked up to the desk, which the public form cannot cover.
 */
class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
        private readonly AppointmentPresenter $presenter,
        private readonly AppointmentFormOptions $options,
    ) {}

    public function index(IndexAppointmentRequest $request): Response
    {
        $paginator = $this->service->paginate(
            $this->service->dataTableQuery($request, 'appointment_date', 'desc'),
        );

        return Inertia::render('APPOINTMENT::Appointment/Index', array_merge(
            [
                'appointments' => $this->service->toDataTable(
                    $paginator,
                    fn (Appointment $appointment): array => $this->presenter->row($appointment),
                ),
                'filters' => $request->filters(),
                'query' => $request->queryState(),
            ],
            $this->options->forIndex(),
        ));
    }

    /**
     * Booking on behalf of a patient. Reuses the public form's slot
     * endpoint for the time picker, so staff see exactly the same
     * availability a visitor would and cannot double-book a slot.
     */
    public function create(): Response
    {
        return Inertia::render('APPOINTMENT::Appointment/Create', $this->options->forCreate());
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        try {
            $appointment = $this->service->book($request->validated());
        } catch (AppointmentException $e) {
            // Slot already taken or already passed - worth saying plainly
            // rather than as a generic failure.
            return back()->withErrors(['slot_start' => $e->getMessage()])->withInput();
        }

        return to_route('appointment.index')
            ->with('success', "Appointment created for {$appointment->name}.");
    }

    public function confirm(ConfirmAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        try {
            $updated = $this->service->confirm($appointment, [
                'serial_mode' => $request->serialMode(),
                'serial' => $request->serialNumber(),
            ]);
        } catch (AppointmentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Appointment confirmed. Serial {$updated->serial}.");
    }

    public function reject(RejectAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        return $this->attempt(
            $appointment,
            'reject',
            'Appointment rejected.',
            ['reason' => $request->validated('reason')],
        );
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        return $this->attempt($appointment, 'cancel', 'Appointment cancelled.');
    }

    public function complete(Appointment $appointment): RedirectResponse
    {
        return $this->attempt($appointment, 'complete', 'Appointment marked complete.');
    }

    public function reopen(Appointment $appointment): RedirectResponse
    {
        return $this->attempt($appointment, 'reopen', 'Appointment reopened.');
    }

    public function token(Appointment $appointment): Response
    {
        $appointment->loadMissing(['doctor.department']);

        return Inertia::render('APPOINTMENT::Appointment/Token', [
            'appointment' => $this->presenter->token($appointment),
        ]);
    }

    /**
     * Run a state change and report either outcome the same way, so a
     * guard failure reads as a message rather than a 500.
     *
     * @param  array<string, mixed>  $context
     */
    private function attempt(
        Appointment $appointment,
        string $transition,
        string $message,
        array $context = [],
    ): RedirectResponse {
        try {
            $this->service->transition($appointment, $transition, $context);
        } catch (AppointmentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
