<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractorPerformanceHistory extends Model
{
    public $timestamps = false;

    protected $table = 'contractor_performance_history';

    protected $fillable = [
        'contractor_id',
        'work_order_id',
        'overall_score',
        'factor_breakdown',
        'notes',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'decimal:2',
            'factor_breakdown' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }
}
