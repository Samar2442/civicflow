<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'subcategories',
        'default_sla_hours',
        'proximity_same_meters',
        'proximity_nearby_meters',
        'proximity_related_meters',
        'duplicate_window_hours',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'subcategories' => 'array',
            'default_sla_hours' => 'integer',
            'proximity_same_meters' => 'integer',
            'proximity_nearby_meters' => 'integer',
            'proximity_related_meters' => 'integer',
            'duplicate_window_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'category_id');
    }
}
