<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\AssetDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'document_type' => ['required', Rule::enum(AssetDocumentType::class)],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xlsx', 'max:10240'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }
}
