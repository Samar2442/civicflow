@extends('layouts.app')
@section('title', 'Financial Transparency & Budgets')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Municipal Financial Accountability</h3>
        <p class="text-muted mb-0">Ledger-backed budget allocations, reservations, commitments, and expenditures</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('finance.budgets') }}" class="btn btn-outline-primary btn-sm">Budgets</a>
        <a href="{{ route('finance.expenditures') }}" class="btn btn-primary btn-sm">Expenditures</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Approved Budget</div><div class="fs-4 fw-bold">${{ number_format($totals['approved'] / 100, 2) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Reserved</div><div class="fs-4 fw-bold text-warning">${{ number_format($totals['reserved'] / 100, 2) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Committed + Spent</div><div class="fs-4 fw-bold text-primary">${{ number_format(($totals['committed'] + $totals['spent']) / 100, 2) }}</div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Remaining Balance</div><div class="fs-4 fw-bold text-success">${{ number_format($totals['remaining'] / 100, 2) }}</div></div></div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3">Recent Expenditures</h5>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Ref</th><th>Department</th><th>Category</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($recentExpenditures as $exp)
                    <tr>
                        <td><code>{{ $exp->transaction_ref }}</code></td>
                        <td>{{ $exp->department?->name }}</td>
                        <td>{{ $exp->expense_category }}</td>
                        <td>${{ number_format($exp->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $exp->payment_status->badgeClass() }}">{{ $exp->payment_status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No expenditures recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
