<?php

namespace App\Models;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Incident extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_code',
        'municipality_id',
        'ward_id',
        'department_id',
        'category_id',
        'subcategory',
        'asset_id',
        'reporter_id',
        'canonical_incident_id',
        'title',
        'description',
        'status',
        'priority_level',
        'risk_score',
        'latitude',
        'longitude',
        'location',
        'address',
        'observed_at',
        'reporter_phone',
        'reporter_email',
        'consent_accepted',
        'is_duplicate',
        'submitted_at',
        'resolved_at',
        'closed_at',
    ];

    protected $hidden = [
        'location',
    ];

    protected function casts(): array
    {
        return [
            'status' => IncidentStatus::class,
            'priority_level' => PriorityLevel::class,
            'risk_score' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'observed_at' => 'datetime',
            'consent_accepted' => 'boolean',
            'is_duplicate' => 'boolean',
            'submitted_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IncidentCategory::class, 'category_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function canonicalIncident(): BelongsTo
    {
        return $this->belongsTo(self::class, 'canonical_incident_id');
    }

    public function linkedDuplicates(): HasMany
    {
        return $this->hasMany(self::class, 'canonical_incident_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(IncidentReport::class);
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(IncidentEvidence::class)->latest();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(IncidentStatusHistory::class)->orderByDesc('recorded_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(IncidentComment::class)->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(IncidentAssignment::class)->latest('assigned_at');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(IncidentFeedback::class);
    }

    public function duplicateCandidates(): HasMany
    {
        return $this->hasMany(DuplicateCandidate::class, 'incident_id')->orderByDesc('total_score');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class)->latest('assessed_at');
    }

    public function latestRiskAssessment(): HasOne
    {
        return $this->hasOne(RiskAssessment::class)->latestOfMany('assessed_at');
    }

    public function riskScoreHistory(): HasMany
    {
        return $this->hasMany(RiskScoreHistory::class)->latest('recorded_at');
    }

    public function communityVerifications(): HasMany
    {
        return $this->hasMany(CommunityVerification::class)->latest();
    }
}
