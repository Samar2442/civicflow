<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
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
            : (int) $user?->municipality_id;

        return [
            'asset_code' => ['nullable', 'string', 'max:48', 'unique:assets,asset_code'],
            'municipality_id' => ['required', 'integer', 'exists:municipalities,id'],
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where('municipality_id', $municipalityId),
            ],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where('municipality_id', $municipalityId),
            ],
            'category_id' => ['required', 'integer', 'exists:asset_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'installation_date' => ['nullable', 'date'],
            'ownership_type' => ['nullable', 'string', 'max:64'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', Rule::enum(AssetCondition::class)],
            'operational_status' => ['required', Rule::enum(AssetStatus::class)],
            'estimated_replacement_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'next_inspection_at' => ['nullable', 'date'],
            'warranty_provider' => ['nullable', 'string', 'max:255'],
            'warranty_expires_at' => ['nullable', 'date'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user() && ! $this->user()->isSuperAdmin()) {
            $this->merge([
                'municipality_id' => $this->user()->municipality_id,
            ]);
        }
    }
}
