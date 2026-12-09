<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

class StoreCareUnitRequest extends UpdateCareUnitRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['slug'] = ['nullable', 'string', 'max:180', 'unique:care_units,slug'];

        return $rules;
    }
}
