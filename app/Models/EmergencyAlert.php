<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmergencyAlert extends Model
{
    protected $fillable = [
        'reference_code',
        'municipality_id',
        'ward_id',
        'created_by',
        'category',
        'severity',
        'title',
        'instructions',
        'status',
        'published_at',
        'expires_at',
        'acknowledged_by',
        'acknowledged_at',
        'withdrawn_by',
        'withdrawn_at',
        'withdrawal_reason',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(EmergencyAlertDelivery::class);
    }
}
