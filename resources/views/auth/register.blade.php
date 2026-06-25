@extends('layouts.auth')

@section('title', 'Register | Campus Patrol Monitoring')

@section('content')
    <h1 class="auth-title">Create guard account</h1>
    <p class="auth-subtitle">
        Register your account to start QR checkpoint scanning, checklist completion, and patrol incident reporting.
    </p>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form">
        @csrf

        <div>
            <label class="field-label" for="name">Full Name</label>
            <div class="input-wrap">
                <span class="input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M5 20a7 7 0 0 1 14 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <input class="auth-input" id="name" type="text" name="name" value="{{ old('name') }}" required>
            </div>
        </div>

        <div>
            <label class="field-label" for="email">Email</label>
            <div class="input-wrap">
                <span class="input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="M4 6h16v12H4z" stroke="currentColor" stroke-width="1.8" />
                        <path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.8" />
                    </svg>
                </span>
                <input class="auth-input" id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>
        </div>

        <div>
            <label class="field-label" for="password">Password</label>
            <div class="input-wrap">
                <span class="input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <rect x="5" y="11" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M8 11V8a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.8"/>
                    </svg>
                </span>
                <input class="auth-input password-field" id="password" type="password" name="password" required>
                <button type="button" class="password-toggle" data-target="password" aria-label="Show password" aria-pressed="false"></button>
            </div>
        </div>

        <div>
            <label class="field-label" for="password_confirmation">Confirm Password</label>
            <div class="input-wrap">
                <span class="input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="m5 12 4 4 10-10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <input class="auth-input password-field" id="password_confirmation" type="password" name="password_confirmation" required>
                <button type="button" class="password-toggle" data-target="password_confirmation" aria-label="Show password" aria-pressed="false"></button>
            </div>
        </div>

        <button class="auth-btn" type="submit">Create Account</button>
    </form>

    <div class="auth-divider">Or register with</div>
    <div class="oauth-actions">
        <a href="{{ route('auth.google.redirect') }}" class="auth-btn secondary oauth">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.24 1.26-.96 2.33-2.04 3.05l3.3 2.56c1.92-1.77 3.03-4.38 3.03-7.5 0-.72-.06-1.41-.18-2.08H12z"/>
                <path fill="#34A853" d="M12 22c2.74 0 5.04-.9 6.72-2.44l-3.3-2.56c-.9.6-2.06.96-3.42.96-2.64 0-4.88-1.78-5.68-4.18l-3.4 2.63A10 10 0 0 0 12 22z"/>
                <path fill="#4A90E2" d="M6.32 13.78A6.02 6.02 0 0 1 6 12c0-.62.11-1.2.32-1.78l-3.4-2.63A10 10 0 0 0 2 12c0 1.62.39 3.14 1.08 4.41l3.24-2.63z"/>
                <path fill="#FBBC05" d="M12 5.96c1.5 0 2.84.51 3.9 1.5l2.9-2.9A9.85 9.85 0 0 0 12 2a10 10 0 0 0-8.92 5.59l3.4 2.63C7.12 7.74 9.36 5.96 12 5.96z"/>
            </svg>
            Continue with Google
        </a>
    </div>

    <p class="auth-meta">
        Already have an account? <a href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
