<?php

namespace App\Http\Requests\Infrastructure;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        /** @var Asset $asset */
        $asset = $this->route('asset');

        return [
            'maintenance_type' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:5000'],
            'started_at' => ['required', 'date'],
            'completed_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where('municipality_id', $asset->municipality_id),
            ],
            'contractor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
    }
}
