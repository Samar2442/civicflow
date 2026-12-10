<?php

namespace App\Models;

use App\Enums\BudgetStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Budget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'municipality_id',
        'department_id',
        'category_id',
        'fiscal_year',
        'title',
        'approved_amount_cents',
        'allocated_amount_cents',
        'reserved_amount_cents',
        'committed_amount_cents',
        'spent_amount_cents',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'approved_amount_cents' => 'integer',
            'allocated_amount_cents' => 'integer',
            'reserved_amount_cents' => 'integer',
            'committed_amount_cents' => 'integer',
            'spent_amount_cents' => 'integer',
            'status' => BudgetStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function remainingBalanceCents(): int
    {
        return $this->approved_amount_cents - $this->reserved_amount_cents - $this->committed_amount_cents - $this->spent_amount_cents;
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class, 'category_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BudgetTransaction::class)->latest('recorded_at');
    }

    public function expenditures(): HasMany
    {
        return $this->hasMany(Expenditure::class)->latest();
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(FinancialApproval::class, 'approvable');
    }
}
