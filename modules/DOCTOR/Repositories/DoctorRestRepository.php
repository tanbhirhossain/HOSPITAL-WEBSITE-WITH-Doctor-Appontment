<?php

namespace Modules\DOCTOR\Repositories;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\CORE\Support\Repositories\BaseRepository;
use Modules\DOCTOR\Interfaces\DoctorRestRepositoryInterface;
use Modules\DOCTOR\Models\Doctor;
use Modules\DOCTOR\Models\DoctorRest;

class DoctorRestRepository extends BaseRepository implements DoctorRestRepositoryInterface
{
    /** @var class-string<DoctorRest> */
    protected string $modelClass = DoctorRest::class;

    protected array $searchable = ['doctor.name', 'type', 'reason'];

    protected array $sortable = [
        'id',
        'start_date',
        'end_date',
        'type',
        'reason',
        'is_active',
        'created_at',
        'doctor.name',
    ];

    protected array $filterable = [
        'doctor_id' => 'doctor_id',
        'type' => 'type',
        'is_active' => 'is_active',
    ];

    protected array $with = ['doctor'];

    public function covering(int $doctorId, Carbon $from, Carbon $to): Collection
    {
        return $this->modelClass::query()
            ->where('doctor_id', $doctorId)
            ->where('is_active', true)
            ->covering($from, $to)
            ->get();
    }

    public function doctorOptions(): array
    {
        return Doctor::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function typeOptions(): array
    {
        return DoctorRest::typeOptions();
    }
}
