@extends('layouts.app')
@section('title', 'Field Inspections')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Field Inspection Management</h3>
        <p class="text-muted mb-0">Schedule, record, and review incident field inspections</p>
    </div>
    @can('create', \App\Models\Inspection::class)
        <a href="{{ route('operations.inspections.create') }}" class="btn btn-primary btn-sm">Schedule Inspection</a>
    @endcan
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Incident</th>
                    <th>Department</th>
                    <th>Inspector</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inspections as $insp)
                    <tr>
                        <td><code>{{ $insp->reference_code }}</code></td>
                        <td><a href="{{ route('staff.incidents.show', $insp->incident) }}"><code>{{ $insp->incident->reference_code }}</code></a> — {{ $insp->incident->title }}</td>
                        <td>{{ $insp->department?->name ?? '-' }}</td>
                        <td>{{ $insp->inspector?->name ?? 'Unassigned' }}</td>
                        <td><span class="badge {{ $insp->status->badgeClass() }}">{{ $insp->status->label() }}</span></td>
                        <td class="text-end"><a href="{{ route('operations.inspections.show', $insp) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No field inspections scheduled.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $inspections->links() }}</div>
</div>
@endsection
