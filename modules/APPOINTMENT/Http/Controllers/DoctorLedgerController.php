<?php

namespace Modules\APPOINTMENT\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\APPOINTMENT\Requests\Fee\DoctorLedgerRequest;
use Modules\APPOINTMENT\Services\DoctorLedgerService;
use Modules\APPOINTMENT\Support\Clock;

class DoctorLedgerController extends Controller
{
    public function __construct(
        private readonly DoctorLedgerService $ledger,
        private readonly Clock $clock,
    ) {}

    public function index(DoctorLedgerRequest $request): Response
    {
        $today = $this->clock->today()->toDateString();
        $from = $request->fromDate() ?? $today;
        $to = $request->toDate() ?? $from;

        $page = $request->boolean('print')
            ? 'APPOINTMENT::Appointment/Print/DoctorLedger'
            : 'APPOINTMENT::Appointment/Ledger';

        return Inertia::render($page, $this->ledger->build(
            $request->doctorId(),
            $from,
            $to,
        ));
    }
}
