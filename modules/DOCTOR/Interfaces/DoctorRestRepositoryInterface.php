<?php

namespace Modules\DOCTOR\Interfaces;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\CORE\Support\Contracts\DataTableRepositoryInterface;

interface DoctorRestRepositoryInterface extends DataTableRepositoryInterface
{
    /**
     * Absence rows whose range intersects [from, to].
     *
     * Only what this module's admin screen needs. The appointment module
     * declares its own narrower interface rather than borrowing this one,
     * so the two modules stay independently changeable.
     *
     * @return Collection<int, \Modules\DOCTOR\Models\DoctorRest>
     */
    public function covering(int $doctorId, Carbon $from, Carbon $to): Collection;

    /** @return array<string, string> */
    public function doctorOptions(): array;

    /** @return array<string, string> */
    public function typeOptions(): array;
}
