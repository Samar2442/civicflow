@extends('layouts.app')
@section('title', 'Asset Maintenance History')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Asset Maintenance History</h3>
        <p class="text-muted mb-0">Historical maintenance and repair records</p>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Started</th>
                    <th>Asset</th>
                    <th>Type</th>
                    <th>Department</th>
                    <th>Contractor</th>
                    @if($canViewFinancial)
                        <th>Cost</th>
                    @endif
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    <tr>
                        <td>{{ $rec->started_at->format('Y-m-d') }}</td>
                        <td>
                            <a href="{{ route('assets.show', $rec->asset) }}"><code>{{ $rec->asset->asset_code }}</code></a>
                            <div class="small text-muted">{{ $rec->asset->name }}</div>
                        </td>
                        <td><span class="badge bg-secondary">{{ $rec->maintenance_type }}</span></td>
                        <td>{{ $rec->department?->name }}</td>
                        <td>{{ $rec->contractor?->name ?? 'In-house' }}</td>
                        @if($canViewFinancial)
                            <td>{{ $rec->cost !== null ? '$' . number_format((float) $rec->cost, 2) : '-' }}</td>
                        @endif
                        <td>{{ $rec->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $canViewFinancial ? 7 : 6 }}" class="text-center text-muted py-4">No maintenance records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
