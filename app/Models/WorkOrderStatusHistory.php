<?php

namespace App\Models;

use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'work_order_status_history';

    protected $fillable = [
        'work_order_id',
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
            'previous_status' => WorkOrderStatus::class,
            'new_status' => WorkOrderStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
