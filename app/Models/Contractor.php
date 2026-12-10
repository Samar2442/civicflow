<?php

namespace App\Models;

use App\Enums\ContractorVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contractor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_code',
        'user_id',
        'municipality_id',
        'business_name',
        'contact_person',
        'email',
        'phone',
        'address',
        'registration_number',
        'service_categories',
        'contract_start_date',
        'contract_expiry_date',
        'contract_status',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'service_categories' => 'array',
            'contract_start_date' => 'date',
            'contract_expiry_date' => 'date',
            'verification_status' => ContractorVerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ContractorDocument::class);
    }

    public function performance(): HasOne
    {
        return $this->hasOne(ContractorPerformance::class);
    }

    public function performanceHistory(): HasMany
    {
        return $this->hasMany(ContractorPerformanceHistory::class)->latest('recorded_at');
    }
}
