<?php

namespace Modules\DOCTOR\Services;

use InvalidArgumentException;
use Illuminate\Support\Carbon;
use Modules\CORE\Support\Services\BaseService;
use Modules\DOCTOR\Interfaces\DoctorRestRepositoryInterface;

class DoctorRestService extends BaseService
{
    public function __construct(DoctorRestRepositoryInterface $repository)
    {
        parent::__construct($repository);
    }

    /** @return array<string, string> */
    public function doctorOptions(): array
    {
        return $this->repository->doctorOptions();
    }

    /** @return array<string, string> */
    public function typeOptions(): array
    {
        return $this->repository->typeOptions();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data): array
    {
        // An empty end_date means an open-ended absence, which the model
        // treats as "from start_date onward". Normalising to null here
        // keeps that meaning unambiguous in storage.
        if (array_key_exists('end_date', $data) && ($data['end_date'] === '' || $data['end_date'] === null)) {
            $data['end_date'] = null;
        }

        if (isset($data['start_date'], $data['end_date'])
            && $data['end_date'] !== null
            && Carbon::parse((string) $data['end_date'])->lessThan(Carbon::parse((string) $data['start_date']))) {
            throw new InvalidArgumentException('The end date cannot be before the start date.');
        }

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        return $data;
    }
}
