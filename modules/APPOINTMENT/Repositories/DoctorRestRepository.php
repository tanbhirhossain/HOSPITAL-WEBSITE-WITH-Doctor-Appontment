<?php

namespace Modules\APPOINTMENT\Repositories;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\APPOINTMENT\Interfaces\DoctorRestRepositoryInterface;
use Modules\DOCTOR\Models\DoctorRest;
use Modules\FRONTEND\Support\PageContent;

class DoctorRestRepository implements DoctorRestRepositoryInterface
{
    /**
     * Queried while the booking calendar renders, so it returns an empty
     * set when the table is absent rather than throwing a 500 before the
     * leave migration has run. Same guard the schedule repository uses.
     */
    public function covering(int $doctorId, Carbon $from, Carbon $to): Collection
    {
        if (! PageContent::tableReady('doctor_rests')) {
            return collect();
        }

        return DoctorRest::query()
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->covering($from, $to)
            ->get();
    }
}
