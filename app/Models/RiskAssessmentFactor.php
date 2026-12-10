<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAssessmentFactor extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'risk_assessment_id',
        'factor_key',
        'factor_label',
        'weight',
        'raw_score',
        'weighted_score',
        'is_missing_data',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:4',
            'raw_score' => 'decimal:2',
            'weighted_score' => 'decimal:2',
            'is_missing_data' => 'boolean',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class, 'risk_assessment_id');
    }
}
