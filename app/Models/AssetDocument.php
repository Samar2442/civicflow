<?php

namespace App\Models;

use App\Enums\AssetDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AssetDocument extends Model
{
    protected $fillable = [
        'asset_id',
        'municipality_id',
        'uploaded_by',
        'documentable_type',
        'documentable_id',
        'document_type',
        'title',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => AssetDocumentType::class,
            'size_bytes' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
