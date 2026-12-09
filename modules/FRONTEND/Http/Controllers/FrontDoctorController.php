<?php

namespace Modules\FRONTEND\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Exceptions\AppointmentException;
use Modules\APPOINTMENT\Services\AppointmentService;
use Modules\FRONTEND\Services\DoctorPageService;
use Modules\FRONTEND\Support\PageContent;

class FrontDoctorController extends Controller
{
    public function __construct(
        private readonly DoctorPageService $service,
        private readonly AppointmentService $appointments,
    ) {
    }

    /**
     * Find-a-doctor. Filters arrive as query string parameters so a
     * filtered result set can be linked and reloaded.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('FRONTEND::Doctor/Find-doctor', $this->service->index($request));
    }

    /** A doctor's public profile with expertises and weekly schedule. */
    public function profile(Request $request, string $slug): Response
    {
        $data = $this->service->profile($slug);

        if ($data === null) {
            return Inertia::render('FRONTEND::Doctor/Doctor-profile', [
                'doctor' => null,
                'colleagues' => [],
            ])->toResponse($request)->setStatusCode(404);
        }

        return Inertia::render('FRONTEND::Doctor/Doctor-profile', $data);
    }

    /**
     * Accept a booking request from the doctor profile.
     *
     * Goes through AppointmentService so a taken or expired slot is
     * refused the same way the multi-step journey refuses it. The
     * previous create() call wrote the row regardless.
     */
    public function storeAppointment(Request $request): RedirectResponse
    {
        if (! PageContent::tableReady('appointments')) {
            return back()->withErrors([
                'appointment' => 'Booking is not available yet. Please call our hotline.',
            ]);
        }

        foreach (['email'] as $field) {
            if ($request->input($field) === '') {
                $request->merge([$field => null]);
            }
        }

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'consultation_type' => ['required', 'string', 'max:30'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'string', 'max:20'],
            'patient_type' => ['required', 'string', 'max:30'],
        ]);

        try {
            $slotStart = Carbon::parse($validated['time'])->format('H:i');
        } catch (\Throwable) {
            return back()->withErrors([
                'time' => 'Please pick a valid time.',
            ]);
        }

        $consultationType = str_contains(strtolower($validated['consultation_type']), 'online')
            ? 'online'
            : 'in_person';

        $patientType = str_contains(strtolower($validated['patient_type']), 'return')
            ? 'returning'
            : 'new';

        try {
            $this->appointments->book([
                'doctor_id' => (int) $validated['doctor_id'],
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'consultation_type' => $consultationType,
                'appointment_date' => $validated['date'],
                'slot_start' => $slotStart,
                'patient_type' => $patientType,
            ]);
        } catch (AppointmentException $e) {
            return back()->withErrors([
                'appointment' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Appointment request failed', ['error' => $e->getMessage()]);

            return back()->withErrors([
                'appointment' => 'We could not record that request. Please try again.',
            ]);
        }

        return back()->with('success', 'Request received. Our team will confirm your appointment by phone.');
    }
}
