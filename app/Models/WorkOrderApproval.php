<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderApproval extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'work_order_id',
        'municipality_id',
        'approver_id',
        'approval_level',
        'decision',
        'approved_amount_cents',
        'notes',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_amount_cents' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
