<?php

namespace Modules\APPOINTMENT\Requests\Slot;

use Illuminate\Foundation\Http\FormRequest;

/** Which dates in a month a doctor can be booked on. */
class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the year/month pair before validation.
     *
     * `filter_var('09', FILTER_VALIDATE_INT)` is false, so a zero-padded
     * month arriving from a query string - `?year=2026&month_number=09` -
     * fails the `integer` rule and 422s, even though 09 is a perfectly
     * valid month. Casting here keeps the rule honest and the endpoint
     * usable from any client.
     */
    protected function prepareForValidation(): void
    {
        $year = $this->input('year');
        $number = $this->input('month_number');

        $this->merge([
            'year' => $year === null ? null : (int) $year,
            'month_number' => $number === null ? null : (int) $number,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            // Either an explicit month, or a year and month pair.
            'month' => ['nullable', 'date_format:Y-m'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100', 'required_without:month'],
            'month_number' => ['nullable', 'integer', 'between:1,12', 'required_without:month'],
        ];
    }

    public function doctorId(): int
    {
        return (int) $this->validated('doctor_id');
    }

    /** @return array{0: int, 1: int} year, month */
    public function period(): array
    {
        $month = $this->validated('month');

        if (is_string($month) && $month !== '') {
            [$year, $number] = explode('-', $month);

            return [(int) $year, (int) $number];
        }

        return [
            (int) $this->validated('year'),
            (int) $this->validated('month_number'),
        ];
    }
}
