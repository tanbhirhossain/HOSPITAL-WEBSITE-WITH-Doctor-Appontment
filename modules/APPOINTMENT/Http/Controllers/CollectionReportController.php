<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Requests\Fee\CollectionReportRequest;
use Modules\APPOINTMENT\Services\CollectionReportService;
use Modules\APPOINTMENT\Support\Clock;

class CollectionReportController extends Controller
{
    public function __construct(
        private readonly CollectionReportService $reports,
        private readonly Clock $clock,
    ) {}

    public function userWise(CollectionReportRequest $request): Response
    {
        $today = $this->clock->today()->toDateString();
        $from = $request->fromDate() ?? $today;
        $to = $request->toDate() ?? $from;
        $page = $request->boolean('print')
            ? 'APPOINTMENT::Appointment/Print/UserCollection'
            : 'APPOINTMENT::Appointment/Collection/User';

        return Inertia::render($page, $this->reports->userWise($from, $to, $request->userId()));
    }

    public function daily(CollectionReportRequest $request): Response
    {
        $today = $this->clock->today()->toDateString();
        $from = $request->fromDate() ?? $today;
        $to = $request->toDate() ?? $from;
        $page = $request->boolean('print')
            ? 'APPOINTMENT::Appointment/Print/DailyCollection'
            : 'APPOINTMENT::Appointment/Collection/Daily';

        return Inertia::render($page, $this->reports->daily($from, $to));
    }
}
