@extends('layouts.app')
@section('title', 'MFA Security Setup')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card p-4">
            <h4 class="fw-bold mb-3">Two-Factor Authentication (TOTP MFA)</h4>
            @if($user->mfa_enabled)
                <div class="alert alert-success">MFA is currently <strong>enabled</strong> on your account.</div>
                <form method="POST" action="{{ route('mfa.disable') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="password" class="form-label">Confirm Password to Disable MFA</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-danger">Disable MFA</button>
                </form>
            @else
                <p class="text-muted">Scan this QR code with Google Authenticator, Authy, or 1Password, then enter the 6-digit code.</p>
                <div class="text-center my-3">{!! $qrSvg !!}</div>
                <p class="small text-center text-muted">Manual Secret: <code>{{ $secret }}</code></p>
                <form method="POST" action="{{ route('mfa.enable') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label">Authenticator Code</label>
                        <input type="text" id="code" name="code" class="form-control" placeholder="123456" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Verify & Enable MFA</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
