@extends('layouts.app')
@section('title', $asset->asset_code . ' — ' . $asset->name)

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-dark">{{ $asset->asset_code }}</span>
            <span class="badge {{ $asset->condition->badgeClass() }}">{{ $asset->condition->label() }}</span>
            <span class="badge {{ $asset->operational_status->badgeClass() }}">{{ $asset->operational_status->label() }}</span>
        </div>
        <h3 class="fw-bold mb-0">{{ $asset->name }}</h3>
        <p class="text-muted mb-0">{{ $asset->category?->name }} &bull; {{ $asset->ward?->name }} &bull; {{ $asset->department?->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary btn-sm">Registry</a>
        @can('update', $asset)
            <a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary btn-sm">Edit Asset</a>
        @endcan
        @can('archive', $asset)
            <form method="POST" action="{{ route('assets.archive', $asset) }}" onsubmit="return confirm('Archive this asset and mark it retired?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Archive</button>
            </form>
        @endcan
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Asset Specifications</h5>
            <div class="row g-3 small">
                <div class="col-md-4"><strong>Municipality:</strong><br>{{ $asset->municipality?->name }}</div>
                <div class="col-md-4"><strong>Coordinates:</strong><br><code>{{ $asset->latitude }}, {{ $asset->longitude }}</code></div>
                <div class="col-md-4"><strong>Address:</strong><br>{{ $asset->address ?? 'N/A' }}</div>
                <div class="col-md-4"><strong>Installation Date:</strong><br>{{ $asset->installation_date?->format('Y-m-d') ?? 'N/A' }}</div>
                <div class="col-md-4"><strong>Last Inspection:</strong><br>{{ $asset->last_inspection_at?->format('Y-m-d H:i') ?? 'Never' }}</div>
                <div class="col-md-4"><strong>Next Inspection:</strong><br>{{ $asset->next_inspection_at?->format('Y-m-d') ?? 'Unscheduled' }}</div>
                <div class="col-md-4"><strong>Ownership:</strong><br>{{ ucfirst($asset->ownership_type) }} {{ $asset->owner_name ? "({$asset->owner_name})" : '' }}</div>
                <div class="col-md-4"><strong>Warranty:</strong><br>{{ $asset->warranty_provider ?? 'N/A' }} {{ $asset->warranty_expires_at ? '(exp ' . $asset->warranty_expires_at->format('Y-m-d') . ')' : '' }}</div>
                @if($canViewFinancial)
                    <div class="col-md-4"><strong>Est. Replacement Cost:</strong><br>${{ number_format((float) $asset->estimated_replacement_cost, 2) }}</div>
                @endif
                <div class="col-12"><strong>Description:</strong><br>{{ $asset->description ?? 'No description provided.' }}</div>
            </div>
        </div>

        {{-- Inspections --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Inspection History ({{ $asset->inspections->count() }})</h5>
            @can('inspect', $asset)
                <form method="POST" action="{{ route('assets.inspections.store', $asset) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light mb-3">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small">Condition Assessment *</label>
                            <select name="condition_rating" class="form-select form-select-sm" required>
                                @foreach($conditions as $c)
                                    <option value="{{ $c->value }}" @selected($asset->condition === $c)>{{ $c->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Follow-up Date</label>
                            <input type="date" name="follow_up_date" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Photo Evidence</label>
                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Inspection notes *" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="recommended_action" class="form-control form-control-sm" placeholder="Recommended action">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Record</button>
                        </div>
                    </div>
                </form>
            @endcan

            @forelse($asset->inspections as $insp)
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $insp->inspected_at->format('Y-m-d H:i') }} — {{ $insp->inspector?->name }}</strong>
                        <span class="badge {{ $insp->condition_rating->badgeClass() }}">{{ $insp->condition_rating->label() }}</span>
                    </div>
                    <div>{{ $insp->notes }}</div>
                    @if($insp->recommended_action)
                        <div class="text-muted">Action: {{ $insp->recommended_action }}</div>
                    @endif
                </div>
            @empty
                <p class="text-muted small mb-0">No inspections recorded yet.</p>
            @endforelse
        </div>

        {{-- Maintenance History --}}
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Maintenance History ({{ $asset->maintenanceHistories->count() }})</h5>
            @can('recordMaintenance', $asset)
                <form method="POST" action="{{ route('assets.maintenance.store', $asset) }}" enctype="multipart/form-data" class="border rounded p-3 bg-light mb-3">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="maintenance_type" class="form-control form-control-sm" placeholder="Type (e.g. Preventive) *" required>
                        </div>
                        <div class="col-md-4">
                            <input type="date" name="started_at" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <input type="date" name="completed_at" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <select name="contractor_user_id" class="form-select form-select-sm">
                                <option value="">In-house / No Contractor</option>
                                @foreach($contractors as $contractor)
                                    <option value="{{ $contractor->id }}">{{ $contractor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="number" step="0.01" min="0" name="cost" class="form-control form-control-sm" placeholder="Cost (optional)">
                        </div>
                        <div class="col-md-4">
                            <input type="file" name="evidence" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-10">
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="Maintenance work description *" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
                        </div>
                    </div>
                </form>
            @endcan

            @forelse($asset->maintenanceHistories as $maint)
                <div class="border-bottom py-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $maint->maintenance_type }} ({{ $maint->started_at->format('Y-m-d') }})</strong>
                        @if($canViewFinancial && $maint->cost !== null)
                            <span class="fw-semibold">${{ number_format((float) $maint->cost, 2) }}</span>
                        @endif
                    </div>
                    <div>{{ $maint->description }}</div>
                    <div class="text-muted">Dept: {{ $maint->department?->name }} @if($maint->contractor) | Contractor: {{ $maint->contractor->name }} @endif</div>
                </div>
            @empty
                <p class="text-muted small mb-0">No maintenance records yet.</p>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Documents --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Documents & Evidence</h5>
            @can('manageDocuments', $asset)
                <form method="POST" action="{{ route('assets.documents.store', $asset) }}" enctype="multipart/form-data" class="mb-3 border rounded p-2 bg-light">
                    @csrf
                    <div class="mb-2">
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Document title *" required>
                    </div>
                    <div class="mb-2">
                        <select name="document_type" class="form-select form-select-sm" required>
                            @foreach($documentTypes as $dt)
                                <option value="{{ $dt->value }}">{{ $dt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <input type="file" name="file" class="form-control form-control-sm" required>
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="is_public" value="1" id="doc_public" class="form-check-input">
                        <label for="doc_public" class="form-check-label small">Publicly downloadable</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">Upload</button>
                </form>
            @endcan
            @forelse($visibleDocuments as $doc)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div>
                        <div class="fw-semibold">{{ $doc->title }}</div>
                        <div class="text-muted">{{ $doc->document_type->label() }}</div>
                    </div>
                    <a href="{{ route('assets.documents.download', [$asset, $doc]) }}" class="btn btn-sm btn-outline-secondary">Download</a>
                </div>
            @empty
                <p class="text-muted small mb-0">No documents available.</p>
            @endforelse
        </div>

        {{-- Nearby Assets --}}
        <div class="card p-4 mb-4">
            <h5 class="fw-bold mb-3">Nearby Infrastructure (2 km)</h5>
            @forelse($nearbyAssets as $near)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div>
                        <a href="{{ route('assets.show', $near) }}" class="fw-semibold text-decoration-none">{{ $near->name }}</a>
                        <div class="text-muted">{{ $near->category?->name }} &bull; {{ round($near->distance_meters) }}m</div>
                    </div>
                    <span class="badge {{ $near->condition->badgeClass() }}">{{ $near->condition->label() }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No nearby assets within 2 km.</p>
            @endforelse
        </div>

        {{-- Condition History --}}
        <div class="card p-4">
            <h5 class="fw-bold mb-3">Condition & Status Timeline</h5>
            @foreach($asset->conditionHistories as $hist)
                <div class="border-bottom py-2 small">
                    <div class="fw-semibold">{{ $hist->recorded_at->format('Y-m-d H:i') }}</div>
                    <div>Condition: {{ $hist->new_condition->label() }} | Status: {{ $hist->new_status->label() }}</div>
                    <div class="text-muted">{{ $hist->reason }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
