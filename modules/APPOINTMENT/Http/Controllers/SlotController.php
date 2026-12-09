<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\APPOINTMENT\Requests\Slot\AvailabilityRequest;
use Modules\APPOINTMENT\Requests\Slot\IndexSlotRequest;
use Modules\APPOINTMENT\Requests\Slot\UpcomingAvailabilityRequest;
use Modules\APPOINTMENT\Services\DoctorAvailability;
use Modules\APPOINTMENT\Support\IntervalPolicy;

/**
 * Reads availability for every public booking surface.
 *
 * Three endpoints over one service: the slots for one date, which dates
 * in a month have any, and the next few bookable dates. The booking
 * journey, the doctor profile and any future client all hit these so
 * they cannot disagree.
 */
class SlotController extends Controller
{
    public function __construct(
        private readonly DoctorAvailability $availability,
        private readonly IntervalPolicy $intervals,
    ) {}

    /** Virtual slots for one doctor on one date. */
    public function index(IndexSlotRequest $request): JsonResponse
    {
        // Passed through unresolved: the engine decides between what the
        // visitor asked for and what the shift publishes.
        $requested = $request->slotInterval();

        try {
            $slots = $this->availability->slots($request->doctorId(), $request->slotDate(), $requested);
        } catch (\Throwable $e) {
            // The booking form sends Accept: application/json; an HTML 500
            // from an unexpected engine failure would leave the date picker
            // looking empty with no log line. Report it, then still hand
            // back JSON so pickDate() can recover.
            report($e);

            return response()->json([
                'date' => $request->slotDate(),
                'interval' => $requested ?? IntervalPolicy::DEFAULT,
                'slots' => [],
            ], 500);
        }

        return response()->json([
            'date' => $request->slotDate(),
            'interval' => $requested ?? IntervalPolicy::DEFAULT,
            'slots' => $slots,
        ]);
    }

    /**
     * Per-date availability for a calendar month, so the date picker can
     * disable days the doctor does not work or that are already full.
     */
    public function availability(AvailabilityRequest $request): JsonResponse
    {
        [$year, $month] = $request->period();

        return response()->json([
            'doctor_id' => $request->doctorId(),
            'month' => sprintf('%04d-%02d', $year, $month),
            'days' => $this->availability->month($request->doctorId(), $year, $month),
        ]);
    }

    /** The next dates that still have a free slot. */
    public function upcoming(UpcomingAvailabilityRequest $request): JsonResponse
    {
        return response()->json([
            'doctor_id' => $request->doctorId(),
            'dates' => $this->availability->upcoming($request->doctorId(), $request->dateLimit()),
        ]);
    }
}
