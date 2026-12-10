<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmergencyAlertDelivery extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'emergency_alert_id',
        'user_id',
        'channel',
        'idempotency_key',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime'];
    }
}
