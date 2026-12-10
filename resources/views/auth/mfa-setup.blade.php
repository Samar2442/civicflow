@extends('layouts.app')
@section('title', 'MFA Security Setup')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-md-6 col-lg-5">
        <div class="card p-4">
            <h4 class="fw-bold mb-2">Two-Factor Authentication (TOTP MFA)</h4>
            @if($user->mfa_enabled)
                <div class="alert alert-success border-0">MFA is currently <strong>enabled</strong> on your account.</div>
                <form method="POST" action="{{ route('mfa.disable') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="password" class="form-label">Confirm Password to Disable MFA</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-danger">Disable MFA</button>
                </form>
            @else
                <p class="small cf-text-slate">Scan this QR code with Google Authenticator or Authy, then enter the 6-digit code.</p>
                <div class="text-center p-3 bg-light rounded border my-3">{!! $qrSvg !!}</div>
                <p class="small text-center cf-text-slate">Manual Secret: <code>{{ $secret }}</code></p>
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
