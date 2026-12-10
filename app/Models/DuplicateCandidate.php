<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DuplicateCandidate extends Model
{
    protected $fillable = [
        'municipality_id',
        'incident_id',
        'candidate_incident_id',
        'total_score',
        'confidence_band',
        'geo_score',
        'category_score',
        'text_score',
        'image_score',
        'time_score',
        'distance_meters',
        'matching_reasons',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'geo_score' => 'decimal:2',
            'category_score' => 'decimal:2',
            'text_score' => 'decimal:2',
            'image_score' => 'decimal:2',
            'time_score' => 'decimal:2',
            'distance_meters' => 'decimal:2',
            'matching_reasons' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id');
    }

    public function candidateIncident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'candidate_incident_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DuplicateReview::class)->latest('reviewed_at');
    }
}
