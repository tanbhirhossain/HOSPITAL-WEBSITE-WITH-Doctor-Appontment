<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Requests\Appointment\DoctorReportRequest;
use Modules\APPOINTMENT\Services\DoctorReportService;
use Modules\APPOINTMENT\Support\Clock;

class DoctorReportController extends Controller
{
    public function __construct(
        private readonly DoctorReportService $reports,
        private readonly Clock $clock,
    ) {}

    public function index(DoctorReportRequest $request): Response
    {
        $today = $this->clock->today()->toDateString();
        $from = $request->fromDate() ?? $today;
        $to = $request->toDate() ?? $from;

        $page = $request->boolean('print')
            ? 'APPOINTMENT::Appointment/Print/DoctorReport'
            : 'APPOINTMENT::Appointment/Report';

        return Inertia::render($page, $this->reports->build(
            $request->doctorId(),
            $from,
            $to,
        ));
    }
}
