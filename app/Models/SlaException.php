<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaException extends Model
{
    protected $fillable = [
        'sla_tracking_id',
        'incident_id',
        'municipality_id',
        'requested_by',
        'approved_by',
        'reason',
        'status',
        'paused_from',
        'paused_until',
    ];

    protected function casts(): array
    {
        return [
            'paused_from' => 'datetime',
            'paused_until' => 'datetime',
        ];
    }

    public function tracking(): BelongsTo
    {
        return $this->belongsTo(SlaTracking::class, 'sla_tracking_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
