<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskScoreHistory extends Model
{
    public $timestamps = false;

    protected $table = 'risk_score_history';

    protected $fillable = [
        'incident_id',
        'risk_assessment_id',
        'previous_score',
        'new_score',
        'previous_classification',
        'new_classification',
        'trigger_event',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_score' => 'decimal:2',
            'new_score' => 'decimal:2',
            'previous_classification' => PriorityLevel::class,
            'new_classification' => PriorityLevel::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
