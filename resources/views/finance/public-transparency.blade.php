@extends('layouts.app')
@section('title', 'Public Expenditure Transparency')

@section('content')
<div class="card p-4">
    <h3 class="fw-bold mb-1">Public Infrastructure Expenditure Summary</h3>
    <p class="text-muted mb-4">Redacted public ledger of approved and paid municipal infrastructure expenditures</p>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th>Ref</th><th>Date</th><th>Department</th><th>Category</th><th>Work Order</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($summaries as $s)
                    <tr>
                        <td><code>{{ $s->transaction_ref }}</code></td>
                        <td>{{ $s->transaction_date?->format('Y-m-d') }}</td>
                        <td>{{ $s->department?->name }}</td>
                        <td>{{ $s->expense_category }}</td>
                        <td>{{ $s->workOrder?->reference_code ?? '-' }}</td>
                        <td>${{ number_format($s->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $s->payment_status->badgeClass() }}">{{ $s->payment_status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No public expenditure records published yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $summaries->links() }}
</div>
@endsection
