<?php

namespace App\Http\Requests\Incidents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $user = $this->user();
        $municipalityId = $user?->isSuperAdmin()
            ? $this->integer('municipality_id')
            : (int) ($user?->municipality_id ?: $this->integer('municipality_id'));

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:incident_categories,id'],
            'subcategory' => ['nullable', 'string', 'max:100'],
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where('municipality_id', $municipalityId),
            ],
            'asset_id' => [
                'nullable',
                'integer',
                Rule::exists('assets', 'id')->where('municipality_id', $municipalityId),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'observed_at' => ['nullable', 'date'],
            'reporter_phone' => ['nullable', 'string', 'max:30'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'consent_accepted' => ['accepted'],
            'save_as_draft' => ['nullable', 'boolean'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,mp4', 'max:15360'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user() && ! $this->user()->isSuperAdmin() && $this->user()->municipality_id) {
            $this->merge([
                'municipality_id' => $this->user()->municipality_id,
            ]);
        }
    }
}
