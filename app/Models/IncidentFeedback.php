<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentFeedback extends Model
{
    protected $table = 'incident_feedback';

    protected $fillable = [
        'incident_id',
        'citizen_id',
        'is_resolved_satisfactorily',
        'rating',
        'comment',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved_satisfactorily' => 'boolean',
            'rating' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }
}
