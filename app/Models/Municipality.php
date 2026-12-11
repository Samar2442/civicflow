<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Municipality extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'region',
        'district',
        'local_body_type',
        'verified_ward_count',
        'center_latitude',
        'center_longitude',
        'official_reference',
        'verification_status',
        'dataset_type',
        'last_verified_at',
        'bounds_geojson',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bounds_geojson' => 'array',
            'is_active' => 'boolean',
            'center_latitude' => 'decimal:7',
            'center_longitude' => 'decimal:7',
            'last_verified_at' => 'datetime',
        ];
    }

    public function wards(): HasMany
    {
        return $this->hasMany(Ward::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function emergencyAlerts(): HasMany
    {
        return $this->hasMany(EmergencyAlert::class);
    }
}
