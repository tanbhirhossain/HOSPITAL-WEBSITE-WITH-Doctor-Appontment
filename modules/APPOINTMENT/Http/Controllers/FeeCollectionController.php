<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Exceptions\FeeException;
use Modules\APPOINTMENT\Models\Appointment;
use Modules\APPOINTMENT\Models\FeeCollection;
use Modules\APPOINTMENT\Requests\Fee\CollectFeeRequest;
use Modules\APPOINTMENT\Requests\Fee\TillRequest;
use Modules\APPOINTMENT\Requests\Fee\VoidFeeRequest;
use Modules\APPOINTMENT\Services\FeeCollectionService;
use Modules\APPOINTMENT\Services\FeeTillService;
use Modules\APPOINTMENT\Support\Clock;
use Modules\APPOINTMENT\Support\FeePresenter;

class FeeCollectionController extends Controller
{
    public function __construct(
        private readonly FeeCollectionService $fees,
        private readonly FeeTillService $till,
        private readonly FeePresenter $presenter,
        private readonly Clock $clock,
    ) {}

    public function index(TillRequest $request): Response
    {
        $day = $request->tillDay() ?? $this->clock->today()->toDateString();

        return Inertia::render('APPOINTMENT::Appointment/Till', $this->till->build(
            $request->doctorId(),
            $day,
            $request->tillStatus(),
        ));
    }

    public function store(CollectFeeRequest $request): RedirectResponse
    {
        try {
            $collection = $this->fees->collectWalkIn($request->payload(), $request->user());
        } catch (FeeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return to_route('appointment.receipt', $collection)
            ->with('success', "Receipt {$collection->receipt_no}. Collected ৳{$collection->paid}.");
    }

    public function collect(CollectFeeRequest $request, Appointment $appointment): RedirectResponse
    {
        try {
            $collection = $this->fees->collectFromAppointment($appointment, $request->payload(), $request->user());
        } catch (FeeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return to_route('appointment.receipt', $collection)
            ->with('success', "Receipt {$collection->receipt_no}. Collected ৳{$collection->paid}.");
    }

    public function receipt(FeeCollection $feeCollection): Response
    {
        $feeCollection->loadMissing(['doctor.department', 'collector']);

        return Inertia::render('APPOINTMENT::Appointment/Receipt', [
            'receipt' => $this->presenter->row($feeCollection),
        ]);
    }

    public function void(VoidFeeRequest $request, FeeCollection $feeCollection): RedirectResponse
    {
        try {
            $this->fees->void($feeCollection, $request->user(), $request->voidReason());
        } catch (FeeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Receipt {$feeCollection->receipt_no} voided.");
    }
}
