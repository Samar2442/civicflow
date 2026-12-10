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
        'bounds_geojson',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bounds_geojson' => 'array',
            'is_active' => 'boolean',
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
}
