<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\AssetCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'inspected_at' => ['nullable', 'date'],
            'condition_rating' => ['required', Rule::enum(AssetCondition::class)],
            'notes' => ['required', 'string', 'max:5000'],
            'recommended_action' => ['nullable', 'string', 'max:2000'],
            'follow_up_date' => ['nullable', 'date'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
