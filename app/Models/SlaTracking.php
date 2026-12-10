<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlaTracking extends Model
{
    protected $fillable = [
        'incident_id',
        'municipality_id',
        'sla_policy_id',
        'started_at',
        'response_due_at',
        'resolution_due_at',
        'first_responded_at',
        'resolved_at',
        'is_paused',
        'paused_at',
        'total_paused_minutes',
        'current_escalation_level',
        'status',
        'approaching_notified_at',
        'breached_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'is_paused' => 'boolean',
            'paused_at' => 'datetime',
            'total_paused_minutes' => 'integer',
            'current_escalation_level' => 'integer',
            'approaching_notified_at' => 'datetime',
            'breached_notified_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(SlaPolicy::class, 'sla_policy_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SlaEvent::class)->latest('occurred_at');
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(SlaEscalation::class)->latest('escalated_at');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(SlaException::class)->latest();
    }
}
