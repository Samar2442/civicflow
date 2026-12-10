<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetPredictionHistory extends Model
{
    public $timestamps = false;

    protected $table = 'asset_prediction_history';

    protected $fillable = [
        'asset_id',
        'failure_recurrence_score',
        'maintenance_priority',
        'confidence_level',
        'contributing_factors',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'failure_recurrence_score' => 'decimal:2',
            'contributing_factors' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
