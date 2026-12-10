<?php

namespace App\Models;

use App\Enums\IncidentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'incident_status_history';

    protected $fillable = [
        'incident_id',
        'acted_by',
        'previous_status',
        'new_status',
        'reason',
        'notes',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => IncidentStatus::class,
            'new_status' => IncidentStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
