<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractorPerformance extends Model
{
    protected $table = 'contractor_performance';

    protected $fillable = [
        'contractor_id',
        'municipality_id',
        'completed_work_orders_count',
        'on_time_score',
        'quality_score',
        'rework_score',
        'evidence_score',
        'recurrence_score',
        'inspection_score',
        'overall_score',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'on_time_score' => 'decimal:2',
            'quality_score' => 'decimal:2',
            'rework_score' => 'decimal:2',
            'evidence_score' => 'decimal:2',
            'recurrence_score' => 'decimal:2',
            'inspection_score' => 'decimal:2',
            'overall_score' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }
}
