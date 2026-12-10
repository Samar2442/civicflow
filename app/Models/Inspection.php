<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\InspectionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inspection extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_code',
        'incident_id',
        'asset_id',
        'municipality_id',
        'ward_id',
        'department_id',
        'scheduled_by',
        'inspector_id',
        'reviewed_by',
        'status',
        'scheduled_at',
        'inspected_at',
        'reviewed_at',
        'latitude',
        'longitude',
        'observed_condition',
        'safety_assessment',
        'damage_severity',
        'description',
        'recommended_action',
        'estimated_repair_cost_cents',
        'required_materials',
        'follow_up_required',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => InspectionStatus::class,
            'observed_condition' => AssetCondition::class,
            'scheduled_at' => 'datetime',
            'inspected_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'estimated_repair_cost_cents' => 'integer',
            'required_materials' => 'array',
            'follow_up_required' => 'boolean',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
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

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(InspectionEvidence::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(InspectionStatusHistory::class)->orderByDesc('recorded_at');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}
