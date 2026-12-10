@extends('layouts.app')
@section('title', 'Municipal Budgets')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Budget Registry & Approvals</h3>
    <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary btn-sm">Finance Hub</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>FY</th><th>Title</th><th>Dept</th><th>Approved</th><th>Remaining</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($budgets as $b)
                            <tr>
                                <td>{{ $b->fiscal_year }}</td>
                                <td>{{ $b->title }}<div class="small text-muted">{{ $b->category?->name }}</div></td>
                                <td>{{ $b->department?->name }}</td>
                                <td>${{ number_format($b->approved_amount_cents / 100, 2) }}</td>
                                <td>${{ number_format($b->remainingBalanceCents() / 100, 2) }}</td>
                                <td><span class="badge {{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                                <td>
                                    @can('approve', $b)
                                        @if($b->status === \App\Enums\BudgetStatus::SUBMITTED)
                                            <form method="POST" action="{{ route('finance.budgets.approve', $b) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="approved" value="1">
                                                <button type="submit" class="btn btn-xs btn-success btn-sm">Approve</button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No budgets found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $budgets->links() }}</div>
        </div>
    </div>

    @can('manage', \App\Models\Budget::class)
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Create Department Budget</h5>
                <form method="POST" action="{{ route('finance.budgets.store') }}">
                    @csrf
                    @if(auth()->user()->isSuperAdmin())
                        <select name="municipality_id" class="form-select form-select-sm mb-2" required>
                            @foreach($municipalities as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
                        </select>
                    @else
                        <input type="hidden" name="municipality_id" value="{{ auth()->user()->municipality_id }}">
                    @endif
                    <select name="department_id" class="form-select form-select-sm mb-2" required>
                        @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                    <select name="category_id" class="form-select form-select-sm mb-2" required>
                        @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                    <input type="number" name="fiscal_year" value="{{ now()->year }}" class="form-control form-control-sm mb-2" required>
                    <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Budget title *" required>
                    <input type="number" step="0.01" min="1" name="approved_amount" class="form-control form-control-sm mb-3" placeholder="Amount *" required>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Submit Budget</button>
                </form>
            </div>
        </div>
    @endcan
</div>
@endsection
