<?php

namespace App\Models;

use App\Enums\AssetCondition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AssetInspection extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'municipality_id',
        'inspector_id',
        'inspected_at',
        'condition_rating',
        'notes',
        'recommended_action',
        'follow_up_date',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'condition_rating' => AssetCondition::class,
            'follow_up_date' => 'date',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(AssetDocument::class, 'documentable');
    }
}
