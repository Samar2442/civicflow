@extends('layouts.app')
@section('title', 'Citizen Registration')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card p-4 p-md-5">
                <div class="mb-4">
                    <h4 class="fw-bold mb-1">Citizen Account Registration</h4>
                    <p class="small cf-text-slate mb-0">Report infrastructure issues and track municipal repairs</p>
                </div>
                <form method="POST" action="{{ route('register.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone (Optional)</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="municipality_id" class="form-label">Municipality</label>
                        <select id="municipality_id" name="municipality_id" class="form-select" required>
                            <option value="">Select Municipality...</option>
                            @foreach($municipalities as $municipality)
                                <option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>{{ $municipality->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password (min 10 chars, mixed case, number, symbol)</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Create Citizen Account</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
