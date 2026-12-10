<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Budget;
use App\Models\BudgetTransaction;
use App\Models\Expenditure;
use App\Models\FinancialApproval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpenditureService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function submit(User $actor, array $data): Expenditure
    {
        return DB::transaction(function () use ($actor, $data): Expenditure {
            $budget = Budget::findOrFail($data['budget_id']);
            $amountCents = (int) round(((float) $data['amount']) * 100);

            $exp = Expenditure::create([
                'transaction_ref' => 'EXP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'municipality_id' => $budget->municipality_id,
                'department_id' => $budget->department_id,
                'budget_id' => $budget->id,
                'work_order_id' => $data['work_order_id'] ?? null,
                'contractor_id' => $data['contractor_id'] ?? null,
                'expense_category' => $data['expense_category'],
                'description' => $data['description'],
                'amount_cents' => $amountCents,
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'invoice_reference' => $data['invoice_reference'] ?? null,
                'payment_status' => PaymentStatus::SUBMITTED->value,
                'submitted_by' => $actor->id,
                'is_public_summary' => (bool) ($data['is_public_summary'] ?? true),
            ]);

            $this->auditLogger->log(
                action: 'finance.expenditure_submitted',
                actor: $actor,
                auditable: $exp,
                newValues: ['amount_cents' => $amountCents],
                municipalityId: $exp->municipality_id,
            );

            return $exp;
        });
    }

    public function approveOrReject(User $approver, Expenditure $expenditure, bool $approved, ?string $notes = null): Expenditure
    {
        if ((int) $expenditure->submitted_by === (int) $approver->id) {
            throw new \DomainException('Submitter cannot approve their own expenditure.');
        }

        return DB::transaction(function () use ($approver, $expenditure, $approved, $notes): Expenditure {
            $lockedExp = Expenditure::lockForUpdate()->findOrFail($expenditure->id);
            if ($lockedExp->payment_status === PaymentStatus::APPROVED || $lockedExp->payment_status === PaymentStatus::PAID) {
                throw new \DomainException('Expenditure has already been approved.');
            }

            $lockedBudget = Budget::lockForUpdate()->findOrFail($lockedExp->budget_id);

            if ($approved) {
                if ($lockedExp->amount_cents > $lockedBudget->remainingBalanceCents() + $lockedBudget->reserved_amount_cents) {
                    throw new \DomainException('Insufficient budget balance to approve expenditure.');
                }

                // Move from reserved (if applicable) or remaining into committed
                $fromReserved = min($lockedExp->amount_cents, $lockedBudget->reserved_amount_cents);
                $lockedBudget->update([
                    'reserved_amount_cents' => $lockedBudget->reserved_amount_cents - $fromReserved,
                    'committed_amount_cents' => $lockedBudget->committed_amount_cents + $lockedExp->amount_cents,
                ]);

                BudgetTransaction::create([
                    'transaction_ref' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                    'municipality_id' => $lockedBudget->municipality_id,
                    'budget_id' => $lockedBudget->id,
                    'work_order_id' => $lockedExp->work_order_id,
                    'type' => 'commitment',
                    'amount_cents' => $lockedExp->amount_cents,
                    'balance_after_cents' => $lockedBudget->refresh()->remainingBalanceCents(),
                    'idempotency_key' => "exp-approve-{$lockedExp->id}",
                    'description' => "Approved expenditure {$lockedExp->transaction_ref}",
                    'acted_by' => $approver->id,
                    'recorded_at' => now(),
                ]);
            }

            $lockedExp->update([
                'payment_status' => $approved ? PaymentStatus::APPROVED->value : PaymentStatus::REJECTED->value,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            FinancialApproval::create([
                'municipality_id' => $lockedExp->municipality_id,
                'approvable_type' => Expenditure::class,
                'approvable_id' => $lockedExp->id,
                'approver_id' => $approver->id,
                'decision' => $approved ? 'approved' : 'rejected',
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            $this->auditLogger->log(
                action: $approved ? 'finance.expenditure_approved' : 'finance.expenditure_rejected',
                actor: $approver,
                auditable: $lockedExp,
                municipalityId: $lockedExp->municipality_id,
            );

            return $lockedExp->refresh();
        });
    }

    public function markPaid(User $actor, Expenditure $expenditure): Expenditure
    {
        return DB::transaction(function () use ($actor, $expenditure): Expenditure {
            $lockedExp = Expenditure::lockForUpdate()->findOrFail($expenditure->id);
            if ($lockedExp->payment_status !== PaymentStatus::APPROVED && $lockedExp->payment_status !== PaymentStatus::SCHEDULED) {
                throw new \DomainException('Only approved or scheduled expenditures can be marked as paid.');
            }

            $lockedBudget = Budget::lockForUpdate()->findOrFail($lockedExp->budget_id);
            $releaseCommitted = min($lockedExp->amount_cents, $lockedBudget->committed_amount_cents);

            $lockedBudget->update([
                'committed_amount_cents' => $lockedBudget->committed_amount_cents - $releaseCommitted,
                'spent_amount_cents' => $lockedBudget->spent_amount_cents + $lockedExp->amount_cents,
            ]);

            BudgetTransaction::create([
                'transaction_ref' => 'TXN-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
                'municipality_id' => $lockedBudget->municipality_id,
                'budget_id' => $lockedBudget->id,
                'work_order_id' => $lockedExp->work_order_id,
                'type' => 'expenditure',
                'amount_cents' => $lockedExp->amount_cents,
                'balance_after_cents' => $lockedBudget->refresh()->remainingBalanceCents(),
                'idempotency_key' => "exp-paid-{$lockedExp->id}",
                'description' => "Recorded payment for {$lockedExp->transaction_ref}",
                'acted_by' => $actor->id,
                'recorded_at' => now(),
            ]);

            $lockedExp->update([
                'payment_status' => PaymentStatus::PAID->value,
                'paid_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'finance.expenditure_paid',
                actor: $actor,
                auditable: $lockedExp,
                municipalityId: $lockedExp->municipality_id,
            );

            return $lockedExp->refresh();
        });
    }
}
