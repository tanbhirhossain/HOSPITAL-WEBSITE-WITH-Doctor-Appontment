<?php

namespace Modules\APPOINTMENT\Requests\Slot;

use Illuminate\Foundation\Http\FormRequest;
use Modules\APPOINTMENT\Support\IntervalPolicy;

/**
 * Slot lookup for the booking form's time picker.
 *
 * Validation used to sit inline in SlotController, which put transport
 * rules in the controller.
 */
class IndexSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'interval' => ['nullable', 'integer', 'in:'.implode(',', IntervalPolicy::ALLOWED)],
        ];
    }

    public function doctorId(): int
    {
        return (int) $this->validated('doctor_id');
    }

    /**
     * Named `slotDate` rather than `date`: Illuminate\Http\Request already
     * declares `date($key, $format, $tz)`, and a FormRequest extends it, so
     * an incompatible no-argument override is a fatal error at class load.
     */
    public function slotDate(): string
    {
        return (string) $this->validated('date');
    }

    /**
     * Null when the caller did not ask, so the policy applies its default.
     *
     * Named `slotInterval` rather than `interval`: Illuminate\Http\Request
     * already declares `interval($key, $unit = null)` — inherited from
     * Illuminate\Support\Traits\InteractsWithData — and a no-argument override
     * is a fatal error at class load, exactly like the `date()` clash. Every
     * accessor on a FormRequest that is not a documented extension point must
     * carry a unique name; tests/Unit/HttpRequestSignatureTest.php enforces it.
     */
    public function slotInterval(): ?int
    {
        $interval = $this->validated('interval');

        return $interval === null ? null : (int) $interval;
    }
}
