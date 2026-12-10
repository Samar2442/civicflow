<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskAssessment extends Model
{
    protected $fillable = [
        'incident_id',
        'municipality_id',
        'configuration_id',
        'final_score',
        'classification',
        'calculation_version',
        'trigger_event',
        'missing_data_warnings',
        'assessed_by',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'classification' => PriorityLevel::class,
            'missing_data_warnings' => 'array',
            'assessed_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function factors(): HasMany
    {
        return $this->hasMany(RiskAssessmentFactor::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
