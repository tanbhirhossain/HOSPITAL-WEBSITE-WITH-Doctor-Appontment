<?php

namespace Modules\DOCTOR\Requests\DoctorRest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\DOCTOR\Models\DoctorRest;

class UpdateDoctorRestRequest extends FormRequest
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
     * Same overlap guard as the store request, except the row being edited
     * is exempt from matching itself.
     *
     * @return \Closure
     */
    private function noOverlap(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            $rest = $this->route('rest') ?? $this->route('doctorRest');
            $ignore = is_object($rest) ? $rest->id : $rest;

            $doctorId = (int) $this->input('doctor_id');
            $start = (string) $value;
            $end = $this->input('end_date') ?: null;

            if ($doctorId === 0 || $start === '') {
                return;
            }

            $exists = DoctorRest::query()
                ->when($ignore, fn ($query) => $query->whereKeyNot($ignore))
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
