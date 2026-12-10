<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expenditure extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_ref',
        'municipality_id',
        'department_id',
        'budget_id',
        'work_order_id',
        'contractor_id',
        'expense_category',
        'description',
        'amount_cents',
        'transaction_date',
        'invoice_reference',
        'payment_status',
        'submitted_by',
        'approved_by',
        'approved_at',
        'paid_at',
        'is_public_summary',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'transaction_date' => 'date',
            'payment_status' => PaymentStatus::class,
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'is_public_summary' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function contractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(FinancialApproval::class, 'approvable');
    }
}
