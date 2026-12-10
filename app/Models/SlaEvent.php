<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sla_tracking_id',
        'incident_id',
        'municipality_id',
        'event_type',
        'escalation_level',
        'details',
        'idempotency_key',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'escalation_level' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function tracking(): BelongsTo
    {
        return $this->belongsTo(SlaTracking::class, 'sla_tracking_id');
    }
}
