<?php

namespace App\Models;

use App\Enums\PriorityLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaPolicy extends Model
{
    protected $fillable = [
        'municipality_id',
        'department_id',
        'incident_category_id',
        'priority_level',
        'response_minutes',
        'resolution_minutes',
        'working_hours_only',
        'work_start_hour',
        'work_end_hour',
        'timezone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'priority_level' => PriorityLevel::class,
            'response_minutes' => 'integer',
            'resolution_minutes' => 'integer',
            'working_hours_only' => 'boolean',
            'work_start_hour' => 'integer',
            'work_end_hour' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }
}
