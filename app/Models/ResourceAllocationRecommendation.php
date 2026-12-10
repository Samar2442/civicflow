<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceAllocationRecommendation extends Model
{
    protected $fillable = [
        'municipality_id',
        'incident_id',
        'original_department_id',
        'recommended_department_id',
        'recommended_officer_id',
        'rationale',
        'factors',
        'approval_status',
        'approved_by',
        'decided_at',
        'decision_reason',
    ];

    protected function casts(): array
    {
        return [
            'factors' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function originalDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'original_department_id');
    }

    public function recommendedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'recommended_department_id');
    }

    public function recommendedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_officer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
