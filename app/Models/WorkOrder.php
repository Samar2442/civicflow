<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_code',
        'incident_id',
        'asset_id',
        'inspection_id',
        'municipality_id',
        'ward_id',
        'department_id',
        'contractor_id',
        'created_by',
        'budget_id',
        'title',
        'description',
        'scope_of_work',
        'priority',
        'status',
        'estimated_cost_cents',
        'approved_cost_cents',
        'actual_cost_cents',
        'planned_start_date',
        'expected_completion_date',
        'actual_started_at',
        'actual_completed_at',
        'required_materials',
        'required_equipment',
        'completion_notes',
        'material_usage',
        'contractor_declaration',
        'rework_count',
        'verified_by',
        'verified_at',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'priority' => PriorityLevel::class,
            'status' => WorkOrderStatus::class,
            'estimated_cost_cents' => 'integer',
            'approved_cost_cents' => 'integer',
            'actual_cost_cents' => 'integer',
            'planned_start_date' => 'date',
            'expected_completion_date' => 'date',
            'actual_started_at' => 'datetime',
            'actual_completed_at' => 'datetime',
            'required_materials' => 'array',
            'required_equipment' => 'array',
            'material_usage' => 'array',
            'contractor_declaration' => 'boolean',
            'rework_count' => 'integer',
            'verified_at' => 'datetime',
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

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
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

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(WorkOrderStatusHistory::class)->orderByDesc('recorded_at');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(WorkOrderApproval::class)->latest('decided_at');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(WorkOrderEvidence::class)->latest();
    }
}
