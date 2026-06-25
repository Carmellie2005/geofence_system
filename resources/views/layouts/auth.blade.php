<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Authentication')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('favicon-circle-512.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        (() => {
            try {
                const storedTheme = localStorage.getItem('campus-theme');
                const systemTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? 'dark'
                    : 'light';
                const nextTheme = storedTheme === 'dark' || storedTheme === 'light'
                    ? storedTheme
                    : systemTheme;
                document.documentElement.setAttribute('data-theme', nextTheme);
            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
    <style>
        :root {
            --text: #0f172a;
            --muted: #64748b;
            --line: #dbe6f4;
            --input-bg: #f3f7fd;
            --card: rgba(255, 255, 255, 0.9);
            --primary: #111827;
            --primary-hover: #0b1220;
            --accent: #22a8f7;
            --danger-bg: #fef2f2;
            --danger-line: #fecaca;
            --danger-text: #991b1b;
            --success-bg: #f0fdf4;
            --success-line: #86efac;
            --success-text: #166534;
        }

        html[data-theme="dark"] {
            color-scheme: dark;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --line: #23314d;
            --input-bg: #0f1b33;
            --card: rgba(15, 23, 42, 0.9);
            --primary: #38bdf8;
            --primary-hover: #0ea5e9;
            --accent: #f472b6;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Public Sans", sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at 8% 2%, rgba(33, 168, 246, 0.14), transparent 24%),
                radial-gradient(circle at 92% 12%, rgba(244, 114, 182, 0.11), transparent 28%),
                linear-gradient(180deg, #f9fbff 0%, #edf2fa 100%);
            display: grid;
            place-items: center;
            padding: 24px 12px;
            overflow-x: hidden;
        }

        html[data-theme="dark"] body {
            background:
                radial-gradient(circle at 8% 2%, rgba(33, 168, 246, 0.2), transparent 24%),
                radial-gradient(circle at 92% 12%, rgba(244, 114, 182, 0.14), transparent 28%),
                linear-gradient(180deg, #0b1220 0%, #080d17 100%);
        }

        .auth-bg-arcs::before,
        .auth-bg-arcs::after {
            content: "";
            position: fixed;
            left: 50%;
            transform: translateX(-50%);
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .auth-bg-arcs::before {
            bottom: -240px;
            width: 920px;
            height: 420px;
        }

        .auth-bg-arcs::after {
            bottom: -320px;
            width: 1220px;
            height: 560px;
            opacity: 0.8;
        }

        .auth-shell {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0;
        }

        .auth-back-float {
            position: fixed;
            top: 18px;
            left: 14px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 10px;
            color: #0f172a;
            background: transparent;
            transition: transform 120ms ease, color 120ms ease, background-color 120ms ease;
        }

        .auth-back-float:hover {
            color: #0369a1;
            background: rgba(255, 255, 255, 0.6);
            transform: translateX(-1px);
        }

        .auth-theme-float {
            position: fixed;
            top: 16px;
            right: 14px;
            z-index: 2;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.86);
            color: var(--text);
            min-height: 34px;
            padding: 0 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-family: "Outfit", sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
        }

        .auth-theme-icon {
            display: inline-flex;
            width: 14px;
            height: 14px;
        }

        .auth-theme-icon svg {
            width: 14px;
            height: 14px;
        }

        .auth-card {
            position: relative;
            width: 100%;
            max-width: 440px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 28px;
            background: var(--card);
            backdrop-filter: blur(10px);
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.12);
            padding: 26px 24px 22px;
        }

        .auth-logo-wrap {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            margin: 0 auto 12px;
            background: #fff;
            border: 1px solid #d9e7f7;
            box-shadow: 0 10px 20px rgba(34, 168, 247, 0.18);
            display: grid;
            place-items: center;
        }

        .auth-logo {
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .auth-title {
            margin: 0;
            text-align: center;
            font-size: 2rem;
            line-height: 1.2;
            font-family: "Outfit", sans-serif;
            font-weight: 700;
        }

        .auth-subtitle {
            margin: 8px auto 18px;
            text-align: center;
            color: var(--muted);
            max-width: 340px;
            font-size: 0.95rem;
        }

        .flash,
        .errors {
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 0.86rem;
            border: 1px solid transparent;
        }

        .flash.success {
            background: var(--success-bg);
            border-color: var(--success-line);
            color: var(--success-text);
        }

        .flash.error,
        .errors {
            background: var(--danger-bg);
            border-color: var(--danger-line);
            color: var(--danger-text);
        }

        .errors ul {
            margin: 0;
            padding-left: 18px;
        }

        .auth-form {
            display: grid;
            gap: 11px;
        }

        .field-label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .auth-input {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--input-bg);
            color: var(--text);
            font: inherit;
            padding: 11px 12px 11px 38px;
        }

        .auth-input.password-field {
            padding-right: 44px;
        }

        .auth-input:focus {
            outline: none;
            border-color: #7dd3fc;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.2);
            background: #f8fbff;
        }

        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            border-radius: 9px;
            border: 1px solid #d9e7f7;
            background: #fff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }

        .password-toggle:hover {
            background: #f4f9ff;
        }

        .auth-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            border: 0;
            border-radius: 14px;
            padding: 11px 14px;
            color: #fff;
            background: linear-gradient(180deg, #1f2937, #0f172a);
            font-family: "Outfit", sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.24);
            transition: 140ms ease;
        }

        .auth-btn:hover {
            background: linear-gradient(180deg, #111827, #020617);
            transform: translateY(-1px);
        }

        .auth-btn.secondary {
            background: #fff;
            color: #0f172a;
            border: 1px solid var(--line);
            box-shadow: none;
        }

        .auth-btn.oauth {
            width: 100%;
            font-size: 0.9rem;
        }

        .auth-btn.oauth svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .auth-meta {
            margin-top: 8px;
            text-align: center;
            color: var(--muted);
            font-size: 0.86rem;
        }

        .auth-meta a {
            color: #0b79bf;
            font-weight: 600;
        }

        .auth-divider {
            margin: 10px 0 2px;
            text-align: center;
            color: #94a3b8;
            font-size: 0.78rem;
            position: relative;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            position: absolute;
            top: 50%;
            width: 36%;
            border-top: 1px dashed #d8e5f5;
        }

        .auth-divider::before { left: 0; }
        .auth-divider::after { right: 0; }

        .oauth-actions {
            margin-top: 10px;
        }

        html[data-theme="dark"] .auth-back-float:hover {
            color: #7dd3fc;
            background: rgba(15, 23, 42, 0.64);
        }

        html[data-theme="dark"] .auth-theme-float {
            background: rgba(15, 23, 42, 0.84);
        }

        html[data-theme="dark"] .auth-logo-wrap {
            background: #0b1428;
            border-color: var(--line);
            box-shadow: 0 10px 20px rgba(2, 6, 23, 0.4);
        }

        html[data-theme="dark"] .auth-input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.24);
            background: #10203e;
        }

        html[data-theme="dark"] .password-toggle {
            border-color: var(--line);
            background: #13213d;
            color: #cbd5e1;
        }

        html[data-theme="dark"] .auth-btn.secondary {
            background: #13213d;
            color: #dbeafe;
        }

        @media (max-width: 900px) {
            .auth-shell {
                max-width: 460px;
                flex-direction: column;
                align-items: center;
                gap: 12px;
            }
        }

        @media (max-width: 540px) {
            .auth-back-float {
                top: 10px;
                left: 8px;
            }

            .auth-theme-float {
                top: 10px;
                right: 8px;
            }

            .auth-card {
                padding: 22px 16px 16px;
                border-radius: 22px;
            }

            .auth-title {
                font-size: 1.74rem;
            }

            .oauth-actions {
                margin-top: 8px;
            }
        }
    </style>
    @stack('head')
</head>
<body class="auth-bg-arcs">
    <a href="{{ route('home') }}" class="auth-back-float" aria-label="Back to Home" title="Back to Home">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </a>
    <button id="authThemeToggle" type="button" class="auth-theme-float" aria-label="Switch to dark mode" aria-pressed="false">
        <span id="authThemeIcon" class="auth-theme-icon" aria-hidden="true"></span>
    </button>

    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-logo-wrap">
                <img src="{{ asset('assets/capstone-logo.png') }}" alt="Campus Patrol Logo" class="auth-logo">
            </div>

            @if (session('success'))
                <div class="flash success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash error">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="errors">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </section>
    </main>

    <script>
        (() => {
            const root = document.documentElement;
            const themeToggle = document.getElementById('authThemeToggle');
            const themeIcon = document.getElementById('authThemeIcon');

            const moonIcon = `
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M20 14.4A8 8 0 1 1 9.6 4a7 7 0 1 0 10.4 10.4Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            `;
            const sunIcon = `
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M12 2v2.2M12 19.8V22M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2 12h2.2M19.8 12H22M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            `;

            const getTheme = () => root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';

            const renderThemeToggle = () => {
                if (!themeToggle || !themeIcon) return;
                const isDark = getTheme() === 'dark';
                themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                themeIcon.innerHTML = isDark ? sunIcon : moonIcon;
            };

            const setTheme = (theme, persist = true) => {
                const nextTheme = theme === 'dark' ? 'dark' : 'light';
                root.setAttribute('data-theme', nextTheme);
                if (persist) {
                    try {
                        localStorage.setItem('campus-theme', nextTheme);
                    } catch (error) {
                        // Ignore storage errors.
                    }
                }
                renderThemeToggle();
            };

            renderThemeToggle();
            if (themeToggle) {
                themeToggle.addEventListener('click', () => {
                    setTheme(getTheme() === 'dark' ? 'light' : 'dark');
                });
            }

            const eyeIcon = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                </svg>
            `;
            const eyeOffIcon = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 3l18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M10.6 6.2a9.6 9.6 0 0 1 1.4-.2c6.5 0 10 6 10 6a16.2 16.2 0 0 1-3.6 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6.1 8.1A16.8 16.8 0 0 0 2 12s3.5 6 10 6c.5 0 1-.04 1.5-.12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            `;

            document.querySelectorAll('.password-toggle').forEach((button) => {
                const targetId = button.getAttribute('data-target');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) return;

                button.innerHTML = eyeIcon;
                button.addEventListener('click', () => {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    button.innerHTML = show ? eyeOffIcon : eyeIcon;
                    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    button.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
