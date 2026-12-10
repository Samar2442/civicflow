@extends('layouts.app')
@section('title', 'Work Orders')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Work Order Management</h3>
        <p class="text-muted mb-0">Authorized repair & maintenance work orders</p>
    </div>
    @can('create', \App\Models\WorkOrder::class)
        <a href="{{ route('operations.work-orders.create') }}" class="btn btn-primary btn-sm">Create Work Order</a>
    @endcan
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Title</th>
                    <th>Department</th>
                    <th>Contractor</th>
                    <th>Est. Cost</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workOrders as $wo)
                    <tr>
                        <td><code>{{ $wo->reference_code }}</code></td>
                        <td>{{ $wo->title }}</td>
                        <td>{{ $wo->department?->name }}</td>
                        <td>{{ $wo->contractor?->business_name ?? 'Unassigned' }}</td>
                        <td>${{ number_format($wo->estimated_cost_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $wo->status->badgeClass() }}">{{ $wo->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('operations.work-orders.show', $wo) }}" class="btn btn-sm btn-outline-primary">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No work orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $workOrders->links() }}</div>
</div>
@endsection
