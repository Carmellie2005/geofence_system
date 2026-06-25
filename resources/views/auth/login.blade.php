@extends('layouts.auth')

@section('title', 'Login | Campus Patrol Monitoring')

@section('content')
    <h1 class="auth-title">Sign in with email</h1>
    <p class="auth-subtitle">
        Access patrol dashboards, checkpoint scans, and incident reporting in one secure web portal.
    </p>

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <div>
            <label class="field-label" for="email">Email</label>
            <div class="input-wrap">
                <span class="input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="M4 6h16v12H4z" stroke="currentColor" stroke-width="1.8" />
                        <path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.8" />
                    </svg>
                </span>
                <input class="auth-input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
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

        <label style="display:inline-flex;align-items:center;gap:8px;font-size:0.84rem;color:#64748b;">
            <input type="checkbox" name="remember" value="1">
            Keep me signed in
        </label>

        <button class="auth-btn" type="submit">Get Started</button>
    </form>

    <div class="auth-divider">Or continue with</div>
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
        No account yet? <a href="{{ route('register') }}">Create guard account</a>
    </p>
@endsection
