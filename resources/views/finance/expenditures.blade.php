@extends('layouts.app')
@section('title', 'Expenditures & Payments')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Expenditure & Payment Tracking</h3>
    <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">Finance Hub</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Ref</th><th>Budget</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse($expenditures as $exp)
                            <tr>
                                <td><code>{{ $exp->transaction_ref }}</code><div class="small text-muted">{{ $exp->description }}</div></td>
                                <td>{{ $exp->budget?->title }}</td>
                                <td>${{ number_format($exp->amount_cents / 100, 2) }}</td>
                                <td><span class="badge {{ $exp->payment_status->badgeClass() }}">{{ $exp->payment_status->label() }}</span></td>
                                <td>
                                    @can('approve', $exp)
                                        @if($exp->payment_status === \App\Enums\PaymentStatus::SUBMITTED)
                                            <form method="POST" action="{{ route('finance.expenditures.approve', $exp) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="approved" value="1">
                                                <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                            </form>
                                        @elseif($exp->payment_status === \App\Enums\PaymentStatus::APPROVED)
                                            <form method="POST" action="{{ route('finance.expenditures.pay', $exp) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Mark Paid</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No expenditures found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $expenditures->links() }}</div>
        </div>
    </div>

    @can('create', \App\Models\Expenditure::class)
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Record Expenditure</h5>
                <form method="POST" action="{{ route('finance.expenditures.store') }}">
                    @csrf
                    <select name="budget_id" class="form-select form-select-sm mb-2" required>
                        @foreach($budgets as $b)<option value="{{ $b->id }}">{{ $b->title }} (Rem: ${{ number_format($b->remainingBalanceCents()/100, 2) }})</option>@endforeach
                    </select>
                    <select name="work_order_id" class="form-select form-select-sm mb-2">
                        <option value="">Optional Work Order</option>
                        @foreach($workOrders as $w)<option value="{{ $w->id }}">{{ $w->reference_code }}</option>@endforeach
                    </select>
                    <select name="contractor_id" class="form-select form-select-sm mb-2">
                        <option value="">Optional Contractor</option>
                        @foreach($contractors as $c)<option value="{{ $c->id }}">{{ $c->business_name }}</option>@endforeach
                    </select>
                    <input type="text" name="expense_category" class="form-control form-control-sm mb-2" placeholder="Expense category *" required>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm mb-2" placeholder="Amount *" required>
                    <input type="text" name="invoice_reference" class="form-control form-control-sm mb-2" placeholder="Invoice reference">
                    <textarea name="description" rows="2" class="form-control form-control-sm mb-3" placeholder="Description *" required></textarea>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Submit Expenditure</button>
                </form>
            </div>
        </div>
    @endcan
</div>
@endsection
