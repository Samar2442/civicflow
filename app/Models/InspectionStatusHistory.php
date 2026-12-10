<?php

namespace App\Models;

use App\Enums\InspectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'inspection_status_history';

    protected $fillable = [
        'inspection_id',
        'acted_by',
        'previous_status',
        'new_status',
        'reason',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => InspectionStatus::class,
            'new_status' => InspectionStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
