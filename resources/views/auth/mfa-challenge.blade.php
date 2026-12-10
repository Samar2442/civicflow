@extends('layouts.app')
@section('title', 'MFA Verification')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card p-4">
                <h4 class="fw-bold mb-2">MFA Verification Required</h4>
                <p class="small cf-text-slate mb-3">Enter the 6-digit code from your authenticator app or a recovery code.</p>
                <form method="POST" action="{{ route('mfa.verify') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label">Verification Code</label>
                        <input type="text" id="code" name="code" class="form-control" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Verify Identity</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
