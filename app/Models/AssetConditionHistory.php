<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetConditionHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'asset_id',
        'changed_by',
        'previous_condition',
        'new_condition',
        'previous_status',
        'new_status',
        'reason',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_condition' => AssetCondition::class,
            'new_condition' => AssetCondition::class,
            'previous_status' => AssetStatus::class,
            'new_status' => AssetStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
