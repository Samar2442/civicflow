<?php

namespace App\Http\Requests\Incidents;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Incident $incident */
        $incident = $this->route('incident');

        return [
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where('municipality_id', $incident->municipality_id),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('municipality_id', $incident->municipality_id),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
