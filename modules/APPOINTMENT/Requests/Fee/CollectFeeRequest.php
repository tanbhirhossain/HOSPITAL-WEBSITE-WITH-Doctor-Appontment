<?php

namespace Modules\APPOINTMENT\Requests\Fee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\APPOINTMENT\Support\FeePolicy;

class CollectFeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['amount', 'discount', 'notes', 'name', 'phone'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $fromAppointment = $this->route('appointment') !== null;

        return [
            'doctor_id' => [$fromAppointment ? 'nullable' : 'required', 'integer', 'exists:doctors,id'],
            'name' => [$fromAppointment ? 'nullable' : 'required', 'string', 'max:120'],
            'phone' => [$fromAppointment ? 'nullable' : 'required', 'string', 'max:30'],
            'fee_type' => ['required', 'string', Rule::in(FeePolicy::TYPES)],
            'amount' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'payment_method' => ['required', 'string', Rule::in(FeePolicy::METHODS)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function feeType(): string
    {
        return (string) $this->validated('fee_type');
    }

    public function feeAmount(): ?float
    {
        $amount = $this->validated('amount');

        return $amount === null ? null : (float) $amount;
    }

    public function feeDiscount(): float
    {
        return (float) ($this->validated('discount') ?? 0);
    }

    public function paymentMethod(): string
    {
        return (string) $this->validated('payment_method');
    }

    public function feeNotes(): ?string
    {
        $notes = $this->validated('notes');

        return is_string($notes) && $notes !== '' ? $notes : null;
    }

    public function doctorId(): ?int
    {
        $id = $this->validated('doctor_id');

        return $id ? (int) $id : null;
    }

    public function patientName(): ?string
    {
        $name = $this->validated('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    public function patientPhone(): ?string
    {
        $phone = $this->validated('phone');

        return is_string($phone) && $phone !== '' ? $phone : null;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'doctor_id' => $this->doctorId(),
            'name' => $this->patientName(),
            'phone' => $this->patientPhone(),
            'fee_type' => $this->feeType(),
            'amount' => $this->feeAmount(),
            'discount' => $this->feeDiscount(),
            'payment_method' => $this->paymentMethod(),
            'notes' => $this->feeNotes(),
        ];
    }
}
