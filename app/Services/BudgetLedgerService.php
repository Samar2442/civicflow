<?php

namespace App\Services;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\BudgetTransaction;
use App\Models\FinancialApproval;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BudgetLedgerService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function createBudget(User $actor, array $data): Budget
    {
        return DB::transaction(function () use ($actor, $data): Budget {
            $amountCents = (int) round(((float) $data['approved_amount']) * 100);

            $budget = Budget::create([
                'municipality_id' => $data['municipality_id'],
                'department_id' => $data['department_id'],
                'category_id' => $data['category_id'],
                'fiscal_year' => (int) $data['fiscal_year'],
                'title' => $data['title'],
                'approved_amount_cents' => $amountCents,
                'allocated_amount_cents' => $amountCents,
                'status' => BudgetStatus::SUBMITTED->value,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                action: 'finance.budget_created',
                actor: $actor,
                auditable: $budget,
                newValues: ['approved_amount_cents' => $amountCents],
                municipalityId: $budget->municipality_id,
            );

            return $budget;
        });
    }

    public function approveBudget(User $approver, Budget $budget, bool $approved, ?string $notes = null): Budget
    {
        if ((int) $budget->created_by === (int) $approver->id) {
            throw new \DomainException('Budget creator cannot approve their own budget.');
        }

        return DB::transaction(function () use ($approver, $budget, $approved, $notes): Budget {
            $locked = Budget::lockForUpdate()->findOrFail($budget->id);
            $newStatus = $approved ? BudgetStatus::APPROVED : BudgetStatus::REJECTED;

            $locked->update([
                'status' => $newStatus->value,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            FinancialApproval::create([
                'municipality_id' => $locked->municipality_id,
                'approvable_type' => Budget::class,
                'approvable_id' => $locked->id,
                'approver_id' => $approver->id,
                'decision' => $approved ? 'approved' : 'rejected',
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            if ($approved) {
                BudgetTransaction::create([
                    'transaction_ref' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                    'municipality_id' => $locked->municipality_id,
                    'budget_id' => $locked->id,
                    'type' => 'allocation',
                    'amount_cents' => $locked->approved_amount_cents,
                    'balance_after_cents' => $locked->remainingBalanceCents(),
                    'idempotency_key' => "budget-approve-{$locked->id}",
                    'description' => "Budget approved for FY {$locked->fiscal_year}",
                    'acted_by' => $approver->id,
                    'recorded_at' => now(),
                ]);
            }

            $this->auditLogger->log(
                action: $approved ? 'finance.budget_approved' : 'finance.budget_rejected',
                actor: $approver,
                auditable: $locked,
                municipalityId: $locked->municipality_id,
            );

            return $locked->refresh();
        });
    }

    public function reserveForWorkOrder(User $actor, Budget $budget, WorkOrder $workOrder, int $amountCents, ?string $idempotencyKey = null): BudgetTransaction
    {
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Reservation amount must be positive.');
        }

        return DB::transaction(function () use ($actor, $budget, $workOrder, $amountCents, $idempotencyKey): BudgetTransaction {
            $key = $idempotencyKey ?? "reserve-wo-{$workOrder->id}-budget-{$budget->id}";
            if ($existing = BudgetTransaction::where('idempotency_key', $key)->first()) {
                return $existing;
            }

            $locked = Budget::lockForUpdate()->findOrFail($budget->id);
            if ($locked->status !== BudgetStatus::APPROVED) {
                throw new \DomainException('Funds can only be reserved from an approved budget.');
            }

            $remaining = $locked->remainingBalanceCents();
            if ($amountCents > $remaining) {
                throw new \DomainException("Insufficient budget balance. Available: {$remaining} cents, requested: {$amountCents} cents.");
            }

            $locked->update([
                'reserved_amount_cents' => $locked->reserved_amount_cents + $amountCents,
            ]);

            $workOrder->update(['budget_id' => $locked->id]);

            $txn = BudgetTransaction::create([
                'transaction_ref' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                'municipality_id' => $locked->municipality_id,
                'budget_id' => $locked->id,
                'work_order_id' => $workOrder->id,
                'type' => 'reservation',
                'amount_cents' => $amountCents,
                'balance_after_cents' => $locked->refresh()->remainingBalanceCents(),
                'idempotency_key' => $key,
                'description' => "Reserved funds for work order {$workOrder->reference_code}",
                'acted_by' => $actor->id,
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'finance.budget_reserved',
                actor: $actor,
                auditable: $txn,
                newValues: ['amount_cents' => $amountCents, 'work_order_id' => $workOrder->id],
                municipalityId: $locked->municipality_id,
            );

            return $txn;
        });
    }

    public function releaseReservation(User $actor, Budget $budget, WorkOrder $workOrder, int $amountCents, string $reason): BudgetTransaction
    {
        return DB::transaction(function () use ($actor, $budget, $workOrder, $amountCents, $reason): BudgetTransaction {
            $locked = Budget::lockForUpdate()->findOrFail($budget->id);
            $releaseCents = min($amountCents, $locked->reserved_amount_cents);

            $locked->update([
                'reserved_amount_cents' => $locked->reserved_amount_cents - $releaseCents,
            ]);

            $txn = BudgetTransaction::create([
                'transaction_ref' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                'municipality_id' => $locked->municipality_id,
                'budget_id' => $locked->id,
                'work_order_id' => $workOrder->id,
                'type' => 'release',
                'amount_cents' => $releaseCents,
                'balance_after_cents' => $locked->refresh()->remainingBalanceCents(),
                'description' => "Released reservation for {$workOrder->reference_code}: {$reason}",
                'acted_by' => $actor->id,
                'recorded_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'finance.budget_released',
                actor: $actor,
                auditable: $txn,
                municipalityId: $locked->municipality_id,
            );

            return $txn;
        });
    }
}
