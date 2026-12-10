<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentRelationship extends Model
{
    protected $fillable = [
        'municipality_id',
        'source_incident_id',
        'target_incident_id',
        'relationship_type',
        'created_by',
        'notes',
    ];

    public function sourceIncident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'source_incident_id');
    }

    public function targetIncident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'target_incident_id');
    }
}
