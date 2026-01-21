@extends('layouts.admin.master')

@section('title', 'Admin Login')

@section('content')
<div class="login-card">
    <div class="login-header">
        <div class="icon-wrapper">
            <i class="bi bi-hospital-fill"></i>
        </div>
        <h4 class="fw-bold">Clinic Admin Portal</h4>
        <p class="text-muted">Sign in to manage your clinic</p>
    </div>

 <form method="POST" action="{{ route('admin.login.submit') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label">
            <i class="bi bi-person-badge-fill me-1"></i> Username
        </label>
        <input type="text" name="username" class="form-control @error('username') is-invalid @enderror" placeholder="Enter your username" value="{{ old('username') }}" required>
        
        @error('username')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="form-label">
            <i class="bi bi-lock-fill me-1"></i> Password
        </label>
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter your password" required>
        
        @error('password')
            <div class="invalid-feedback">
                {{ $message }}
            </div>
        @enderror
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="rememberMe" name="remember" {{ old('remember') ? 'checked' : '' }}>
            <label for="rememberMe" class="form-check-label">Remember me</label>
        </div>
        <a href="#" class="text-decoration-none" style="color:#00acc1;">Forgot password?</a>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2">
        <i class="bi bi-box-arrow-in-right me-1"></i> Login
    </button>
</form>


    <div class="extra-links mt-3">
        <p>Need help? <a href="#">Contact Support</a></p>
    </div>
</div>
@endsection
