<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaEscalation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sla_tracking_id',
        'incident_id',
        'municipality_id',
        'previous_level',
        'new_level',
        'notified_user_id',
        'reason',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_level' => 'integer',
            'new_level' => 'integer',
            'escalated_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function notifiedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notified_user_id');
    }
}
