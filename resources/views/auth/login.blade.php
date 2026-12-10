@extends('layouts.app')
@section('title', 'Sign In')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="cf-brand-mark mx-auto mb-3" style="width:42px;height:42px;"><i class="bi bi-layers-half"></i></div>
                    <h4 class="fw-bold mb-1">Sign in to CIVICFLOW</h4>
                    <p class="small cf-text-slate mb-0">Access your municipal operations or citizen portal</p>
                </div>
                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-check mb-4">
                        <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                        <label for="remember" class="form-check-label small cf-text-slate">Keep me signed in</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Sign In</button>
                </form>
                <div class="text-center mt-4 small cf-text-slate">
                    Citizen? <a href="{{ route('register') }}" class="text-decoration-none fw-semibold cf-text-royal">Create an account</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
