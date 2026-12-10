<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractorDocument extends Model
{
    protected $fillable = [
        'contractor_id',
        'municipality_id',
        'uploaded_by',
        'document_type',
        'title',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
    ];

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }
}
