<?php

namespace Modules\DOCTOR\Requests\DoctorRest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\DOCTOR\Models\DoctorRest;

class StoreDoctorRestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d', $this->noOverlap()],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'type' => ['nullable', Rule::in(DoctorRest::TYPES)],
            'reason' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'end_date.after_or_equal' => 'The end date must not be before the start date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'doctor_id' => 'doctor',
            'start_date' => 'start date',
            'end_date' => 'end date',
        ];
    }

    /**
     * Two live absences for one doctor may not overlap: the slot engine
     * would see two rows for the same date and whether the day is blocked
     * would depend on which one it read first.
     *
     * @return \Closure
     */
    private function noOverlap(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            $doctorId = (int) $this->input('doctor_id');
            $start = (string) $value;
            $end = $this->input('end_date') ?: null;

            if ($doctorId === 0 || $start === '') {
                return;
            }

            $exists = DoctorRest::query()
                ->where('doctor_id', $doctorId)
                ->where('is_active', true)
                ->where('start_date', '<=', $end ?? $start)
                ->where(function ($query) use ($start): void {
                    $query->whereNull('end_date')->orWhere('end_date', '>=', $start);
                })
                ->exists();

            if ($exists) {
                $fail('This doctor already has time off booked covering part of that period.');
            }
        };
    }
}
