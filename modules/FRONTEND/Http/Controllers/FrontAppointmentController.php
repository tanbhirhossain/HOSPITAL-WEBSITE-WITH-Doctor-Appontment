<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FRONTEND\Support\PageContent;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Services\AppointmentService;
use Modules\FRONTEND\Services\AppointmentPageService;

/**
 * The multi-step booking journey.
 *
 * Steps 1-3 are browsing, so they read through GET/JSON and keep their
 * state in the browser. Only the final submit writes, and every row
 * lands as `pending` for the hospital to confirm by phone.
 */
class FrontAppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentPageService $service,
        private readonly AppointmentService $appointments,
    ) {}

    public function index(): Response
    {
        return Inertia::render('FRONTEND::Appointment/Booking', [
            'departments' => $this->service->departments(),
            'available' => PageContent::tableReady('appointments'),
            // Set by store() and read back on the redirect, so the
            // confirmation screen can quote a reference.
            'reference' => session('appointment_reference'),
        ]);
    }

    /** Doctors for one department, for step 2. */
    public function doctors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'gender' => ['nullable', 'string', 'in:any,male,female'],
        ]);

        return response()->json([
            'doctors' => $this->service->doctors(
                $validated['department_id'] ?? null,
                $validated['gender'] ?? null,
            ),
        ]);
    }


    public function store(Request $request): RedirectResponse
    {
        if (! PageContent::tableReady('appointments')) {
            return back()->withErrors([
                'appointment' => 'Booking is not available yet. Please call our hotline.',
            ]);
        }

        // Optional inputs arrive as '' when left blank. `nullable` only
        // passes on null, so without this an empty email, age or gender
        // would fail its rule and reject the whole booking. Done here
        // rather than relying on the global ConvertEmptyStringsToNull
        // middleware, which is easy to drop from bootstrap/app.php.
        foreach (['department_id', 'email', 'age', 'gender', 'notes'] as $field) {
            if ($request->input($field) === '') {
                $request->merge([$field => null]);
            }
        }

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'visit_type' => ['required', 'string', 'max:20'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'special_assistance' => ['nullable', 'boolean'],
        ]);

        try {
            $appointment = $this->appointments->book([
                'doctor_id' => (int) $validated['doctor_id'],
                'department_id' => $validated['department_id'] ?? null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'consultation_type' => str_contains(strtolower($validated['visit_type']), 'video')
                    ? 'online'
                    : 'in_person',
                'appointment_date' => $validated['date'],
                'slot_start' => $validated['time'],
                'notes' => $this->notes($validated),
            ]);
        } catch (\Throwable $e) {
            Log::error('Appointment request failed', ['error' => $e->getMessage()]);

            // A lost race for the last slot is worth telling the visitor
            // about plainly; anything else is a fault on our side.
            return back()->withErrors([
                'appointment' => $e instanceof AppointmentException
                    ? $e->getMessage()
                    : 'We could not record that request. Please try again.',
            ]);
        }

        return back()
            ->with('success', 'Request received. Our team will confirm your appointment by phone.')
            ->with('appointment_reference', $this->service->reference((int) $appointment->id));
    }


    /**
     * The table has one free-text notes column, so the extra fields from
     * the form are folded into it rather than silently dropped.
     *
     * @param  array<string, mixed>  $data
     */
    private function notes(array $data): ?string
    {
        $parts = [];

        if (! empty($data['age'])) {
            $parts[] = 'Age: '.$data['age'];
        }

        if (! empty($data['gender'])) {
            $parts[] = 'Gender: '.ucfirst($data['gender']);
        }

        if (! empty($data['special_assistance'])) {
            $parts[] = 'Requires special assistance';
        }

        if (! empty($data['notes'])) {
            $parts[] = $data['notes'];
        }

        return $parts ? implode(' | ', $parts) : null;
    }
}
