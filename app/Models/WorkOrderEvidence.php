<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderEvidence extends Model
{
    protected $table = 'work_order_evidence';

    protected $fillable = [
        'work_order_id',
        'municipality_id',
        'uploaded_by',
        'stage',
        'title',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
