<?php

namespace Modules\FRONTEND\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\FRONTEND\Models\HomeCollection;

/**
 * The public home collection form.
 *
 * Validation messages are written for a patient, not a developer: they say
 * what to do rather than what is wrong with the payload.
 */
class StoreHomeCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Bangladeshi numbers arrive as +8801…, 8801…, 01… and with spaces
        // or dashes. Normalise once here so the model and the SMS gateway
        // both see 01XXXXXXXXX.
        $phone = preg_replace('/[^0-9]/', '', (string) $this->input('phone'));

        if (str_starts_with($phone, '880')) {
            $phone = '0'.substr($phone, 3);
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => $phone,
            'email' => $this->filled('email') ? trim((string) $this->input('email')) : null,
            'address' => trim((string) $this->input('address')),
            'area' => $this->filled('area') ? trim((string) $this->input('area')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxDays = (int) config('home_collection.max_days_ahead', 30);

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'area' => ['nullable', 'string', 'max:120'],
            'preferred_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays($maxDays)->toDateString()],
            'preferred_slot' => ['required', 'in:'.implode(',', array_keys(HomeCollection::SLOTS))],
            'test_type' => ['nullable', 'in:'.implode(',', array_keys(HomeCollection::TEST_TYPES))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $maxDays = (int) config('home_collection.max_days_ahead', 30);

        return [
            'name.required' => 'Please tell us your name.',
            'name.min' => 'Please enter your full name.',
            'phone.required' => 'We need a mobile number to call you before the visit.',
            'phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, for example 01712345678.',
            'address.required' => 'Please give the address the phlebotomist should come to.',
            'address.min' => 'Please add a little more detail — house, road and area.',
            'preferred_date.required' => 'Choose a day for the visit.',
            'preferred_date.after_or_equal' => 'Please choose today or a later date.',
            'preferred_date.before_or_equal' => 'We only schedule up to '.$maxDays.' days ahead. Please call 10699 for anything sooner.',
            'preferred_slot.required' => 'Choose a time window that suits you.',
            'consent.accepted' => 'Please accept the home visit terms to continue.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'preferred_date' => 'preferred date',
            'preferred_slot' => 'preferred time',
            'test_type' => 'test type',
        ];
    }

    /** Only the fields the model is allowed to take. */
    public function payload(): array
    {
        return $this->safe()->only([
            'name', 'phone', 'email', 'age', 'gender',
            'address', 'area', 'preferred_date', 'preferred_slot',
            'test_type', 'notes',
        ]);
    }
}
