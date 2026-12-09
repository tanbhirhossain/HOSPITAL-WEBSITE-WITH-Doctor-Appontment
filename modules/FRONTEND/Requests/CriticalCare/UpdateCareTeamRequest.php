<?php

namespace Modules\FRONTEND\Requests\CriticalCare;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\FRONTEND\Models\CareTeam;
use Modules\FRONTEND\Models\CareUnit;

class UpdateCareTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var CareUnit $unit */
        $unit = $this->route('unit');
        /** @var CareTeam $team */
        $team = $this->route('team');

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:180',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('care_teams', 'slug')
                    ->where('care_unit_id', $unit->id)
                    ->ignore($team->id),
            ],
            'lead' => ['nullable', 'string', 'max:2000'],
            'initials' => ['nullable', 'string', 'max:8'],
            'action_label' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
