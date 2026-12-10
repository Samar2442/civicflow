@extends('layouts.app')
@section('title', 'Asset Categories')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Infrastructure Asset Categories</h3>
        <p class="text-muted mb-0">Standardized municipal asset taxonomy and default SLA targets</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Category Name</th>
                            <th>Default SLA</th>
                            <th>Visible Assets</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td><code>{{ $cat->code }}</code></td>
                                <td>
                                    <span class="d-inline-block rounded-circle me-2" style="width:10px;height:10px;background:{{ $cat->marker_color }}"></span>
                                    {{ $cat->name }}
                                </td>
                                <td>{{ $cat->default_sla_hours }}h</td>
                                <td><span class="badge bg-light text-dark border">{{ $cat->assets_count }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('category.manage'))
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3">Add Custom Category</h5>
                <form method="POST" action="{{ route('infrastructure.categories.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Code (max 16) *</label>
                        <input type="text" name="code" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Marker Color *</label>
                        <input type="color" name="marker_color" value="#0d6efd" class="form-control form-control-color form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Default SLA Hours *</label>
                        <input type="number" name="default_sla_hours" value="48" min="1" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Create Category</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
