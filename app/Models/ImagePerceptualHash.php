<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagePerceptualHash extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'incident_evidence_id',
        'incident_id',
        'algorithm',
        'hash_hex',
        'is_generic_warning',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_generic_warning' => 'boolean',
            'computed_at' => 'datetime',
        ];
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(IncidentEvidence::class, 'incident_evidence_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
