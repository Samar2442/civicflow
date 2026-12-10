<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_code',
        'municipality_id',
        'ward_id',
        'department_id',
        'category_id',
        'created_by',
        'name',
        'description',
        'address',
        'latitude',
        'longitude',
        'location',
        'installation_date',
        'ownership_type',
        'owner_name',
        'condition',
        'operational_status',
        'estimated_replacement_cost',
        'last_inspection_at',
        'next_inspection_at',
        'warranty_provider',
        'warranty_expires_at',
        'is_public',
    ];

    protected $hidden = [
        'location',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'installation_date' => 'date',
            'condition' => AssetCondition::class,
            'operational_status' => AssetStatus::class,
            'estimated_replacement_cost' => 'decimal:2',
            'last_inspection_at' => 'datetime',
            'next_inspection_at' => 'date',
            'warranty_expires_at' => 'date',
            'is_public' => 'boolean',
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
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function conditionHistories(): HasMany
    {
        return $this->hasMany(AssetConditionHistory::class)->orderByDesc('recorded_at');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(AssetInspection::class)->orderByDesc('inspected_at');
    }

    public function maintenanceHistories(): HasMany
    {
        return $this->hasMany(AssetMaintenanceHistory::class)->orderByDesc('started_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AssetDocument::class)->latest();
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->latest();
    }
}
