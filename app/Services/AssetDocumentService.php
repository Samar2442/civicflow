<?php

namespace App\Services;

use App\Enums\AssetDocumentType;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class AssetDocumentService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function store(
        User $actor,
        Asset $asset,
        UploadedFile $file,
        AssetDocumentType $documentType,
        string $title,
        bool $isPublic = false,
        ?Model $documentable = null,
    ): AssetDocument {
        $directory = sprintf('assets/%d/%d', $asset->municipality_id, $asset->id);
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = Str::uuid()->toString() . '.' . strtolower($extension);

        $path = $file->storeAs($directory, $filename, 'local');

        $document = AssetDocument::create([
            'asset_id' => $asset->id,
            'municipality_id' => $asset->municipality_id,
            'uploaded_by' => $actor->id,
            'documentable_type' => $documentable ? $documentable::class : null,
            'documentable_id' => $documentable?->getKey(),
            'document_type' => $documentType->value,
            'title' => $title,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'is_public' => $isPublic,
        ]);

        $this->auditLogger->log(
            action: 'asset.document_uploaded',
            actor: $actor,
            auditable: $document,
            newValues: ['title' => $title, 'type' => $documentType->value],
            municipalityId: $asset->municipality_id,
        );

        return $document;
    }
}
