@extends('layouts.app')
@section('title', 'Municipal Admin Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">{{ $municipality->name }} — Administration</h3>
        <p class="text-muted mb-0">Municipality Code: <code>{{ $municipality->code }}</code></p>
    </div>
    <a href="{{ route('municipalities.show', $municipality) }}" class="btn btn-outline-primary btn-sm">View Wards & Departments</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Active Wards</div>
            <div class="fs-3 fw-bold">{{ $wardsCount }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Departments</div>
            <div class="fs-3 fw-bold">{{ $departmentsCount }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <div class="text-muted small">Municipality Users</div>
            <div class="fs-3 fw-bold">{{ $users->count() }}</div>
        </div>
    </div>
</div>

<div class="card p-4">
    <h5 class="fw-bold mb-3">Municipality User & Role Management</h5>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Assigned Roles</th>
                    <th>Assign Role</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $target)
                    <tr>
                        <td>{{ $target->name }}</td>
                        <td>{{ $target->email }}</td>
                        <td>
                            @foreach($target->roles as $r)
                                <span class="badge bg-secondary">{{ $r->name }}</span>
                            @endforeach
                        </td>
                        <td>
                            @if($target->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.roles.assign', $target) }}" class="d-flex gap-2">
                                    @csrf
                                    <select name="role_id" class="form-select form-select-sm" style="max-width: 200px;">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                                </form>
                            @else
                                <span class="text-muted small">Self-modification blocked</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
