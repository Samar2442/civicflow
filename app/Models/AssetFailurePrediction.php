<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetFailurePrediction extends Model
{
    protected $fillable = [
        'asset_id',
        'municipality_id',
        'failure_recurrence_score',
        'maintenance_priority',
        'risk_trend',
        'confidence_level',
        'data_sufficiency_note',
        'contributing_factors',
        'data_period_days',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'failure_recurrence_score' => 'decimal:2',
            'contributing_factors' => 'array',
            'calculated_at' => 'datetime',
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
}
