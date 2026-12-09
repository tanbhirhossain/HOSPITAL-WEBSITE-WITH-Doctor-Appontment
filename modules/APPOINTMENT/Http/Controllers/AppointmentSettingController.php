<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Requests\Appointment\UpdateDeskRequest;
use Modules\APPOINTMENT\Services\AppointmentDesk;
use Modules\APPOINTMENT\Support\SerialPolicy;

class AppointmentSettingController extends Controller
{
    public function __construct(
        private readonly AppointmentDesk $desk,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('APPOINTMENT::Appointment/Settings', [
            'serial_mode' => $this->desk->defaultMode(),
            'serial_start' => $this->desk->serialStart(),
            'serial_modes' => SerialPolicy::MODES,
        ]);
    }

    public function update(UpdateDeskRequest $request): RedirectResponse
    {
        $this->desk->update($request->serialMode(), $request->serialStart());

        return back()->with('success', 'Desk settings saved.');
    }
}
