<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AnomalyFlag extends Model
{
    protected $fillable = [
        'reference_code',
        'municipality_id',
        'anomaly_type',
        'severity',
        'subject_type',
        'subject_id',
        'risk_score',
        'description',
        'evidence_references',
        'review_status',
        'assigned_auditor_id',
        'resolution_notes',
        'reviewed_at',
        'detected_at',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'decimal:2',
            'evidence_references' => 'array',
            'reviewed_at' => 'datetime',
            'detected_at' => 'datetime',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function assignedAuditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_auditor_id');
    }
}
