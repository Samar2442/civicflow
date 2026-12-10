# CIVICFLOW — Budget Ledger Architecture

## Append-Only Ledger (`budget_transactions`)
Every financial state change appends an immutable row to `budget_transactions` (`allocation`, `revision`, `reservation`, `release`, `commitment`, `expenditure`) with `balance_after_cents` and an optional unique `idempotency_key`.

## Concurrency & Negative-Balance Protection
- `BudgetLedgerService::reserveForWorkOrder()` acquires a pessimistic row lock (`Budget::lockForUpdate()->findOrFail($id)`) inside `DB::transaction()`.
- Remaining balance is computed as `approved_amount_cents - reserved_amount_cents - committed_amount_cents - spent_amount_cents`.
- Requests exceeding remaining balance throw `DomainException`, preventing concurrent double-reservation or negative balances.
