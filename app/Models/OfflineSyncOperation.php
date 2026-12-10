<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineSyncOperation extends Model
{
    protected $fillable = [
        'client_uuid',
        'user_id',
        'municipality_id',
        'operation_type',
        'entity_type',
        'entity_id',
        'client_created_at',
        'payload',
        'status',
        'retry_count',
        'server_ack_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'client_created_at' => 'datetime',
            'server_ack_at' => 'datetime',
            'retry_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
