<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Campus Security Patrol Monitoring')</title>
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
            --bg: #f5f7fc;
            --surface: #ffffff;
            --surface-soft: #f8fbff;
            --line: #e4ebf5;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #21a8f6;
            --primary-dark: #148ad9;
            --accent: #f472b6;
            --danger: #dc2626;
            --success: #16a34a;
            --warning: #d97706;
            --radius: 18px;
            --shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
        }

        html[data-theme="dark"] {
            color-scheme: dark;
            --bg: #090f1d;
            --surface: #0f172a;
            --surface-soft: #111d34;
            --line: #223150;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --primary: #38bdf8;
            --primary-dark: #0284c7;
            --accent: #f472b6;
            --danger: #f87171;
            --success: #4ade80;
            --warning: #f59e0b;
            --shadow: 0 14px 30px rgba(2, 6, 23, 0.5);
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
        }

        html[data-theme="dark"] body {
            background:
                radial-gradient(circle at 8% 2%, rgba(56, 189, 248, 0.16), transparent 24%),
                radial-gradient(circle at 92% 12%, rgba(244, 114, 182, 0.13), transparent 28%),
                linear-gradient(180deg, #0b1220 0%, #080d17 100%);
        }

        body.page-loading {
            overflow: hidden;
        }

        h1, h2, h3, h4 {
            margin-top: 0;
            font-family: "Outfit", sans-serif;
            letter-spacing: 0.01em;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .app-shell {
            display: grid;
            min-height: 100vh;
        }

        .app-shell.auth {
            grid-template-columns: 272px minmax(0, 1fr);
        }

        .app-shell.guest {
            grid-template-columns: minmax(0, 1fr);
        }

        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--line);
            padding: 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: sticky;
            top: 0;
            height: 100vh;
            transition: transform 180ms ease;
            z-index: 45;
        }

        .brand {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 10px;
            border-radius: 14px;
            background: var(--surface-soft);
            border: 1px solid var(--line);
        }

        .brand-logo-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid #dbe7f7;
            box-shadow: 0 8px 14px rgba(20, 138, 217, 0.12);
            display: grid;
            place-items: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .brand-logo {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }

        .brand-title {
            font-size: 0.93rem;
            font-weight: 600;
        }

        .brand-sub {
            font-size: 0.75rem;
            color: var(--muted);
        }

        .side-nav {
            display: flex;
            flex-direction: column;
            gap: 12px;
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            padding-right: 2px;
        }

        .side-nav::-webkit-scrollbar {
            width: 6px;
        }

        .side-nav::-webkit-scrollbar-thumb {
            background: #d9e5f5;
            border-radius: 999px;
        }

        .menu-group {
            display: grid;
            gap: 6px;
            padding: 8px;
            border: 1px solid #e5edf8;
            border-radius: 12px;
            background: #fbfdff;
        }

        .menu-subtitle {
            margin: 0 2px 2px;
            font-size: 0.66rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #8aa0bd;
            font-weight: 700;
        }

        .menu-title {
            margin: 2px 8px 4px;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.11em;
            color: #94a3b8;
            font-weight: 600;
        }

        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 10px 11px;
            border-radius: 12px;
            font-size: 0.87rem;
            color: #334155;
            border: 1px solid transparent;
            transition: 150ms ease;
        }

        .nav-link-icon {
            width: 16px;
            height: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: color 150ms ease;
            flex-shrink: 0;
        }

        .nav-link-icon svg {
            width: 16px;
            height: 16px;
        }

        .nav-link-label {
            line-height: 1;
        }

        .nav-link:hover {
            border-color: #d7e5f6;
            background: #f4f9ff;
            transform: translateX(2px);
        }

        .nav-link:hover .nav-link-icon {
            color: #0ea5e9;
        }

        .nav-link.active {
            color: #0369a1;
            border-color: #bae6fd;
            background: #eff8ff;
            font-weight: 600;
            box-shadow: inset 0 0 0 1px rgba(186, 230, 253, 0.7);
        }

        .nav-link.active .nav-link-icon {
            color: #0284c7;
        }

        .logout-btn {
            margin-top: auto;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--text);
            padding: 10px 12px;
            cursor: pointer;
            font-family: "Outfit", sans-serif;
        }

        .content {
            padding: 18px 18px 88px;
            width: 100%;
        }

        .app-shell.guest .content {
            max-width: 1160px;
            margin: 0 auto;
            padding-top: 26px;
        }

        .topbar {
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            margin-bottom: 14px;
            position: relative;
            overflow: visible;
            z-index: 30;
        }

        .topbar::before {
            content: "";
            position: absolute;
            inset: 0 auto auto 0;
            height: 3px;
            width: 100%;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            opacity: 0.58;
            pointer-events: none;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-toggle {
            border: 1px solid var(--line);
            background: #fff;
            color: #0f172a;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .sidebar-toggle svg {
            width: 16px;
            height: 16px;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(15, 23, 42, 0.35);
            opacity: 0;
            pointer-events: none;
            transition: opacity 170ms ease;
        }

        .sidebar-overlay.show {
            opacity: 1;
            pointer-events: auto;
        }

        .topbar-logo {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid #dbe7f7;
            background: #fff;
            padding: 2px;
            object-fit: contain;
        }

        .top-meta {
            font-size: 0.84rem;
            color: var(--muted);
        }

        .user-pill {
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--surface);
            padding: 7px 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
        }

        .user-role-icon {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .user-role-icon svg {
            width: 14px;
            height: 14px;
        }

        .user-role-icon.supervisor {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .user-role-icon.guard {
            background: #ecfdf5;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 16px;
            transition: 160ms ease;
        }

        .panel:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 32px rgba(15, 23, 42, 0.1);
        }

        .grid {
            display: grid;
            gap: 12px;
        }

        .grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }

        .page-title {
            margin: 0;
            font-size: 1.36rem;
        }

        .subtle {
            color: var(--muted);
            font-size: 0.86rem;
        }

        .field-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
        }

        .input,
        select.input,
        textarea.input {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            color: var(--text);
            padding: 10px 11px;
            font: inherit;
        }

        .input:focus,
        select.input:focus,
        textarea.input:focus {
            outline: none;
            border-color: #7dd3fc;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.18);
        }

        .password-toggle-wrap {
            position: relative;
            width: 100%;
        }

        .password-toggle-wrap .input,
        .password-toggle-wrap input[type="password"],
        .password-toggle-wrap input[type="text"] {
            padding-right: 42px;
        }

        .password-toggle-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 1px solid #dbe7f7;
            background: #f8fbff;
            color: #1e293b;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }

        .password-toggle-btn:hover {
            background: #eef6ff;
        }

        .btn {
            border: 0;
            border-radius: 12px;
            padding: 10px 14px;
            font-family: "Outfit", sans-serif;
            font-weight: 600;
            font-size: 0.84rem;
            cursor: pointer;
            color: #fff;
            background: linear-gradient(130deg, var(--primary), var(--primary-dark));
            box-shadow: 0 10px 16px rgba(36, 164, 242, 0.24);
            transition: 140ms ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 18px rgba(36, 164, 242, 0.3);
        }

        .btn-secondary {
            color: #1e293b;
            border: 1px solid var(--line);
            background: var(--surface-soft);
            box-shadow: none;
        }

        .theme-toggle {
            width: 40px;
            min-width: 40px;
            height: 40px;
            padding: 0;
            justify-content: center;
        }

        .theme-toggle-icon {
            display: inline-flex;
            width: 14px;
            height: 14px;
            align-items: center;
            justify-content: center;
        }

        .theme-toggle-icon svg {
            width: 14px;
            height: 14px;
        }

        .notification-wrap {
            position: relative;
        }

        .notification-toggle {
            width: 40px;
            min-width: 40px;
            height: 40px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .notification-toggle svg {
            width: 16px;
            height: 16px;
        }

        .notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: 0.66rem;
            font-weight: 700;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            border: 2px solid #fff;
        }

        .notification-panel {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            width: min(360px, calc(100vw - 24px));
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 18px 30px rgba(15, 23, 42, 0.16);
            overflow: hidden;
            z-index: 120;
            opacity: 0;
            transform: translateY(-4px);
            pointer-events: none;
            transition: opacity 140ms ease, transform 140ms ease;
        }

        .notification-panel.open {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }

        .notification-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            background: #f8fbff;
        }

        .notification-head strong {
            font-family: "Outfit", sans-serif;
            font-size: 0.9rem;
        }

        .notification-mark-read {
            border: 0;
            background: transparent;
            color: #0284c7;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }

        .notification-list {
            max-height: 360px;
            overflow-y: auto;
            display: grid;
        }

        .notification-item {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: start;
            gap: 8px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            background: #fff;
            transition: background 120ms ease;
        }

        .notification-item:hover {
            background: #f8fbff;
        }

        .notification-item.unread {
            background: #eff8ff;
        }

        .notification-dot {
            margin-top: 5px;
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #38bdf8;
            flex-shrink: 0;
        }

        .notification-dot.warn { background: #f59e0b; }
        .notification-dot.danger { background: #ef4444; }
        .notification-dot.info { background: #38bdf8; }

        .notification-title {
            margin: 0;
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.35;
        }

        .notification-message {
            margin: 3px 0 0;
            font-size: 0.76rem;
            color: #475569;
            line-height: 1.45;
        }

        .notification-time {
            font-size: 0.68rem;
            color: #94a3b8;
            margin-top: 2px;
            white-space: nowrap;
        }

        .notification-empty {
            padding: 14px 12px;
            font-size: 0.8rem;
            color: #64748b;
            text-align: center;
        }

        .btn-danger {
            background: linear-gradient(130deg, #ef4444, #dc2626);
            box-shadow: 0 10px 16px rgba(220, 38, 38, 0.24);
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .topbar-actions {
            margin-left: auto;
            justify-content: flex-end;
        }

        .flash {
            margin-bottom: 12px;
            border-radius: 12px;
            border: 1px solid transparent;
            padding: 10px 12px;
            font-size: 0.88rem;
        }

        .flash.success {
            border-color: #86efac;
            background: #f0fdf4;
            color: #166534;
        }

        .flash.error {
            border-color: #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }

        .errors {
            margin-bottom: 12px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            background: #fef2f2;
            color: #991b1b;
            padding: 10px 12px;
            font-size: 0.88rem;
        }

        .errors ul {
            margin: 0;
            padding-left: 18px;
        }

        .tag {
            display: inline-flex;
            border-radius: 999px;
            padding: 4px 9px;
            font-family: "Outfit", sans-serif;
            font-weight: 600;
            font-size: 0.73rem;
        }

        .tag.good { background: #dcfce7; color: #166534; }
        .tag.bad { background: #fee2e2; color: #991b1b; }
        .tag.warn { background: #ffedd5; color: #9a3412; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
            border-radius: 12px;
            overflow: hidden;
        }

        th, td {
            border-bottom: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
            padding: 10px;
        }

        th {
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.73rem;
            color: #64748b;
            background: #f8fbff;
        }

        .mobile-nav {
            display: none;
        }

        .pagination,
        .campus-pagination {
            margin-top: 10px;
        }

        .campus-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .campus-pagination--simple {
            justify-content: flex-end;
        }

        .campus-pagination__summary {
            font-size: 0.82rem;
            color: var(--muted);
        }

        .campus-pagination__summary strong {
            color: var(--text);
            font-weight: 700;
        }

        .campus-pagination__list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }

        .campus-pagination__list li {
            margin: 0;
        }

        .campus-pagination__list a,
        .campus-pagination__list span {
            min-width: 36px;
            height: 36px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--surface);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
            line-height: 1;
            transition: 140ms ease;
        }

        .campus-pagination__list a:hover {
            background: #f4f9ff;
            border-color: #d7e5f6;
            color: #0f172a;
            transform: translateY(-1px);
        }

        .campus-pagination__list li.is-active span {
            color: #fff;
            border-color: var(--primary-dark);
            background: linear-gradient(130deg, var(--primary), var(--primary-dark));
            box-shadow: 0 8px 14px rgba(33, 168, 246, 0.24);
        }

        .campus-pagination__list li.is-disabled span {
            color: #94a3b8;
            background: var(--surface-soft);
            border-color: var(--line);
            cursor: not-allowed;
        }

        /* Global preloader with animated logo */
        .app-loader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: grid;
            place-items: center;
            background: rgba(245, 248, 255, 0.84);
            backdrop-filter: blur(3px);
            transition: opacity 240ms ease, visibility 240ms ease;
        }

        .app-loader.hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .loader-card {
            position: relative;
            width: 120px;
            height: 120px;
            display: grid;
            place-items: center;
            border-radius: 18px;
            background: #fff;
            border: 1px solid #dce8f8;
            box-shadow: 0 16px 28px rgba(20, 138, 217, 0.18);
        }

        .loader-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
            animation: logoBob 1.2s ease-in-out infinite;
            z-index: 2;
        }

        .loader-ring {
            position: absolute;
            width: 96px;
            height: 96px;
            border-radius: 50%;
            border: 4px solid #dbeafe;
            border-top-color: #21a8f6;
            animation: spin 1s linear infinite;
        }

        .loader-text {
            position: absolute;
            bottom: -26px;
            width: max-content;
            font-size: 0.78rem;
            color: #3b82f6;
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes logoBob {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        @media (max-width: 980px) {
            .app-shell.auth { grid-template-columns: 1fr; }
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                bottom: 0;
                width: min(84vw, 290px);
                height: 100vh;
                box-shadow: 0 14px 30px rgba(15, 23, 42, 0.2);
                transform: translateX(-104%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-toggle {
                display: inline-flex;
            }

            .sidebar-overlay {
                display: block;
            }

            .content { padding: 12px 12px 90px; }
            .app-shell.guest .content { padding-top: 14px; }
            .grid.two, .grid.three { grid-template-columns: 1fr; }

            .topbar {
                flex-wrap: wrap;
                align-items: flex-start;
                gap: 10px;
            }

            .topbar-left {
                min-width: 0;
                width: 100%;
            }

            .topbar-actions {
                width: 100%;
                margin-left: 0;
                justify-content: flex-start;
            }

            .user-pill {
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .mobile-nav {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(74px, 1fr));
                gap: 6px;
                position: fixed;
                left: 10px;
                right: 10px;
                bottom: 10px;
                z-index: 30;
                border: 1px solid var(--line);
                border-radius: 16px;
                background: rgba(255, 255, 255, 0.96);
                box-shadow: var(--shadow);
                padding: 8px;
            }

            .mobile-nav a {
                text-align: center;
                font-size: 0.76rem;
                border-radius: 10px;
                padding: 8px 4px;
                color: #475569;
                border: 1px solid transparent;
            }

            .mobile-nav a.active {
                color: #fff;
                background: linear-gradient(130deg, var(--primary), var(--primary-dark));
            }
        }

        @media (max-width: 680px) {
            .content {
                padding: 10px 10px 88px;
            }

            .campus-pagination {
                justify-content: center;
            }

            .campus-pagination__summary {
                width: 100%;
                text-align: center;
            }

            .campus-pagination__list {
                width: 100%;
                justify-content: center;
            }

            .topbar {
                padding: 10px;
                border-radius: 14px;
            }

            .topbar-left strong {
                display: block;
                font-size: 0.92rem;
                line-height: 1.25;
            }

            .top-meta {
                font-size: 0.76rem;
                line-height: 1.3;
            }

            .topbar-actions .btn,
            .topbar-actions .btn-secondary {
                padding: 9px 11px;
                font-size: 0.78rem;
            }

            .user-pill {
                padding: 6px 10px;
                font-size: 0.76rem;
            }

            .panel {
                padding: 12px;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                width: min(92vw, 320px);
                padding: 12px 10px;
            }

            .brand {
                padding: 8px;
            }

            .mobile-nav {
                left: 8px;
                right: 8px;
                bottom: 8px;
                padding: 6px;
                gap: 4px;
                border-radius: 14px;
            }

            .mobile-nav a {
                font-size: 0.7rem;
                padding: 7px 2px;
            }

            .page-title {
                font-size: 1.18rem;
            }
        }

        html[data-theme="dark"] .menu-title {
            color: #7f8da6;
        }

        html[data-theme="dark"] .menu-group {
            background: #0f1a31;
            border-color: #243654;
        }

        html[data-theme="dark"] .menu-subtitle {
            color: #8fa7c8;
        }

        html[data-theme="dark"] .brand-logo-wrap,
        html[data-theme="dark"] .topbar-logo {
            background: #0b1428;
            border-color: var(--line);
            box-shadow: none;
        }

        html[data-theme="dark"] .topbar {
            background: rgba(15, 23, 42, 0.9);
        }

        html[data-theme="dark"] .sidebar-toggle {
            background: #0f172a;
            color: var(--text);
        }

        html[data-theme="dark"] .nav-link {
            color: #cbd5e1;
        }

        html[data-theme="dark"] .nav-link-icon {
            color: #94a3b8;
        }

        html[data-theme="dark"] .nav-link:hover {
            border-color: #294369;
            background: #12203a;
        }

        html[data-theme="dark"] .nav-link.active {
            color: #7dd3fc;
            border-color: #3b82f6;
            background: rgba(14, 116, 144, 0.2);
            box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.5);
        }

        html[data-theme="dark"] .field-label {
            color: #cbd5e1;
        }

        html[data-theme="dark"] .input,
        html[data-theme="dark"] select.input,
        html[data-theme="dark"] textarea.input {
            background: #0f1b33;
        }

        html[data-theme="dark"] .input:focus,
        html[data-theme="dark"] select.input:focus,
        html[data-theme="dark"] textarea.input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.24);
        }

        html[data-theme="dark"] .password-toggle-btn {
            border-color: var(--line);
            background: #13223f;
            color: #cbd5e1;
        }

        html[data-theme="dark"] .btn-secondary {
            color: #dbeafe;
        }

        html[data-theme="dark"] th {
            color: #9db0cd;
            background: #101d34;
        }

        html[data-theme="dark"] .mobile-nav {
            background: rgba(15, 23, 42, 0.96);
        }

        html[data-theme="dark"] .mobile-nav a {
            color: #cbd5e1;
        }

        html[data-theme="dark"] .app-loader {
            background: rgba(7, 11, 20, 0.82);
        }

        html[data-theme="dark"] .loader-card {
            background: #0f172a;
            border-color: var(--line);
            box-shadow: 0 16px 28px rgba(2, 6, 23, 0.52);
        }

        html[data-theme="dark"] .loader-ring {
            border-color: #1f3458;
            border-top-color: var(--primary);
        }

        html[data-theme="dark"] .loader-text {
            color: #93c5fd;
        }

        html[data-theme="dark"] .notification-badge {
            border-color: #0f172a;
        }

        html[data-theme="dark"] .notification-panel {
            background: #0f172a;
            border-color: #223150;
            box-shadow: 0 18px 30px rgba(2, 6, 23, 0.5);
        }

        html[data-theme="dark"] .notification-head {
            border-bottom-color: #223150;
            background: #111d34;
        }

        html[data-theme="dark"] .notification-title {
            color: #e2e8f0;
        }

        html[data-theme="dark"] .notification-message {
            color: #94a3b8;
        }

        html[data-theme="dark"] .notification-item {
            border-bottom-color: #223150;
            background: #0f172a;
        }

        html[data-theme="dark"] .notification-item:hover {
            background: #111d34;
        }

        html[data-theme="dark"] .notification-item.unread {
            background: #10223f;
        }
    </style>
    @stack('head')
</head>
<body class="page-loading">
@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $isGuard = $user?->isGuard() ?? false;
    $logoPath = asset('assets/capstone-logo.png');
    $latestNotifications = collect();
    $unreadNotificationsCount = 0;
    if ($user) {
        $latestNotifications = $user->notifications()->latest()->limit(8)->get();
        $unreadNotificationsCount = $user->unreadNotifications()->count();
    }
@endphp

<div id="app-loader" class="app-loader" aria-live="polite" aria-label="Loading">
    <div class="loader-card">
        <span class="loader-ring"></span>
        <img src="{{ $logoPath }}" alt="Campus Patrol Logo" class="loader-logo">
        <span class="loader-text">LOADING</span>
    </div>
</div>

<div class="app-shell {{ auth()->check() ? 'auth' : 'guest' }}">
    @auth
        <aside id="appSidebar" class="sidebar" aria-label="Sidebar menu">
            <a href="{{ route('dashboard') }}" class="brand">
                <span class="brand-logo-wrap">
                    <img src="{{ $logoPath }}" alt="Campus Patrol Logo" class="brand-logo">
                </span>
                <span>
                    <div class="brand-title">Campus Patrol</div>
                    <div class="brand-sub">Monitoring Console</div>
                </span>
            </a>

            <nav class="side-nav">
                <span class="menu-title">{{ $isAdmin ? 'Supervisor Menu' : 'Guard Menu' }}</span>
                @if ($isAdmin)
                    <section class="menu-group" aria-label="Overview">
                        <div class="menu-subtitle">Overview</div>
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M3 12.5 12 4l9 8.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-7.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="nav-link-label">Dashboard</span>
                        </a>
                    </section>

                    <section class="menu-group" aria-label="Patrol Management">
                        <div class="menu-subtitle">Patrol Management</div>
                        <a class="nav-link {{ request()->routeIs('admin.guards.*') ? 'active' : '' }}" href="{{ route('admin.guards.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M3 19a6 6 0 0 1 12 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16 8h5M18.5 5.5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Guard Accounts</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Schedules</span>
                        </a>
                    </section>

                    <section class="menu-group" aria-label="Monitoring">
                        <div class="menu-subtitle">Monitoring</div>
                        <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M7 4h10l4 4v12H7a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M17 4v4h4M9 12h6M9 16h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Patrol Logs</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.incidents.*') ? 'active' : '' }}" href="{{ route('admin.incidents.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 4 3 20h18L12 4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 10v4M12 17h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Incidents</span>
                        </a>
                    </section>

                    <section class="menu-group" aria-label="Analytics and Reports">
                        <div class="menu-subtitle">Analytics &amp; Reports</div>
                        <a class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}" href="{{ route('admin.analytics.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M4 20V9M10 20V4M16 20v-7M22 20v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Analytics</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3v5h5M9 13h6M9 17h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Reports</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M19.4 14.9a7.97 7.97 0 0 0 0-5.8l2-1.6-2-3.4-2.4.7a8.2 8.2 0 0 0-5-2.9l-.4-2.5h-4l-.4 2.5a8.2 8.2 0 0 0-5 2.9l-2.4-.7-2 3.4 2 1.6a7.97 7.97 0 0 0 0 5.8l-2 1.6 2 3.4 2.4-.7a8.2 8.2 0 0 0 5 2.9l.4 2.5h4l.4-2.5a8.2 8.2 0 0 0 5-2.9l2.4.7 2-3.4-2-1.6Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="10" cy="12" r="2.6" stroke="currentColor" stroke-width="1.6"/></svg>
                            </span>
                            <span class="nav-link-label">Settings</span>
                        </a>
                    </section>
                @else
                    <section class="menu-group" aria-label="Overview">
                        <div class="menu-subtitle">Overview</div>
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M3 12.5 12 4l9 8.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-7.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="nav-link-label">Dashboard</span>
                        </a>
                    </section>

                    <section class="menu-group" aria-label="Patrol">
                        <div class="menu-subtitle">Patrol</div>
                        <a class="nav-link {{ request()->routeIs('guard.schedules.*') ? 'active' : '' }}" href="{{ route('guard.schedules.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">My Schedule</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('guard.scan*') ? 'active' : '' }}" href="{{ route('guard.scan') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><rect x="4" y="4" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="4" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="4" y="14" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.8"/><path d="M14 14h6v6M17 14v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Start Patrol</span>
                        </a>
                    </section>

                    <section class="menu-group" aria-label="Records">
                        <div class="menu-subtitle">Records</div>
                        <a class="nav-link {{ request()->routeIs('guard.incidents.*') ? 'active' : '' }}" href="{{ route('guard.incidents.index') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 4 3 20h18L12 4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 10v4M12 17h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </span>
                            <span class="nav-link-label">Incidents</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('guard.history*') ? 'active' : '' }}" href="{{ route('guard.history') }}">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M3 12a9 9 0 1 0 2.64-6.36" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M3 4v4h4M12 8v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="nav-link-label">History</span>
                        </a>
                    </section>
                @endif
            </nav>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </aside>
        <div id="sidebarOverlay" class="sidebar-overlay" aria-hidden="true"></div>
    @endauth

    <main class="content">
        <header class="topbar">
            <div class="topbar-left">
                @auth
                    <button id="sidebarToggle" class="sidebar-toggle" type="button" aria-label="Toggle sidebar menu" aria-controls="appSidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                @endauth
                <img src="{{ $logoPath }}" alt="Campus Patrol Logo" class="topbar-logo">
                <div>
                    @auth
                        <strong>{{ now()->format('l, M d, Y') }}</strong>
                        <div class="top-meta">{{ $isAdmin ? 'Supervisor Web Console' : 'Guard Patrol Interface' }}</div>
                    @else
                        <strong>Campus Security Patrol Monitoring System</strong>
                        <div class="top-meta">Web-based QR patrol verification and incident reporting</div>
                    @endauth
                </div>
            </div>
            <div class="actions topbar-actions">
                <button id="themeToggle" type="button" class="btn btn-secondary theme-toggle" aria-label="Switch to dark mode" aria-pressed="false">
                    <span id="themeToggleIcon" class="theme-toggle-icon" aria-hidden="true"></span>
                </button>
                @auth
                    <div id="notificationWrap" class="notification-wrap">
                        <button
                            id="notificationToggle"
                            type="button"
                            class="btn btn-secondary notification-toggle"
                            aria-label="Open notifications"
                            aria-expanded="false"
                            aria-controls="notificationPanel"
                        >
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M15 18H5a1 1 0 0 1-.8-1.6l1.6-2.2V10a6 6 0 1 1 12 0v4.2l1.6 2.2A1 1 0 0 1 18.6 18H15Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M10 20a2 2 0 0 0 4 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                            @if ($unreadNotificationsCount > 0)
                                <span class="notification-badge">{{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}</span>
                            @endif
                        </button>

                        <section id="notificationPanel" class="notification-panel" aria-label="Notifications">
                            <header class="notification-head">
                                <strong>Notifications</strong>
                                @if ($unreadNotificationsCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}" data-no-loader>
                                        @csrf
                                        <button type="submit" class="notification-mark-read">Mark all read</button>
                                    </form>
                                @endif
                            </header>
                            <div class="notification-list">
                                @forelse ($latestNotifications as $notification)
                                    @php
                                        $data = is_array($notification->data) ? $notification->data : [];
                                        $title = is_string($data['title'] ?? null) && trim($data['title']) !== ''
                                            ? $data['title']
                                            : 'System Update';
                                        $message = is_string($data['message'] ?? null) ? $data['message'] : '';
                                        $actionUrl = is_string($data['action_url'] ?? null) && trim($data['action_url']) !== ''
                                            ? $data['action_url']
                                            : route('dashboard');
                                        $level = is_string($data['level'] ?? null) ? strtolower($data['level']) : 'info';
                                        if (! in_array($level, ['info', 'warn', 'danger'], true)) {
                                            $level = 'info';
                                        }
                                        $isUnread = $notification->read_at === null;
                                    @endphp
                                    <a
                                        class="notification-item {{ $isUnread ? 'unread' : '' }}"
                                        href="{{ route('notifications.read', ['notification' => $notification->id, 'redirect' => $actionUrl]) }}"
                                    >
                                        <span class="notification-dot {{ $level }}" aria-hidden="true"></span>
                                        <div>
                                            <p class="notification-title">{{ $title }}</p>
                                            <p class="notification-message">{{ $message }}</p>
                                        </div>
                                        <time class="notification-time">{{ $notification->created_at?->diffForHumans() }}</time>
                                    </a>
                                @empty
                                    <div class="notification-empty">No notifications yet.</div>
                                @endforelse
                            </div>
                        </section>
                    </div>

                    <span class="user-pill">
                        @if ($isAdmin)
                            <span class="user-role-icon supervisor" title="Supervisor">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3l7 3v5c0 5-3.5 8.5-7 10-3.5-1.5-7-5-7-10V6l7-3Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9 11h6M9 14h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </span>
                        @else
                            <span class="user-role-icon guard" title="Guard">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="8" r="3" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M6 20a6 6 0 0 1 12 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                    <path d="M4 12l2-1m14 1 2-1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </span>
                        @endif
                        {{ $user->name }}
                        <span class="tag {{ $isAdmin ? 'warn' : 'good' }}">{{ strtoupper($user->role) }}</span>
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary">Login</a>
                    <a href="{{ route('register') }}" class="btn">Register</a>
                @endauth
            </div>
        </header>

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
    </main>
</div>

@auth
    <nav class="mobile-nav">
        @if ($isGuard)
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="{{ request()->routeIs('guard.schedules.*') ? 'active' : '' }}" href="{{ route('guard.schedules.index') }}">Schedule</a>
            <a class="{{ request()->routeIs('guard.scan*') ? 'active' : '' }}" href="{{ route('guard.scan') }}">Patrol</a>
            <a class="{{ request()->routeIs('guard.incidents.*') ? 'active' : '' }}" href="{{ route('guard.incidents.index') }}">Incidents</a>
        @else
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="{{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}">Schedules</a>
            <a class="{{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index') }}">Logs</a>
            <a class="{{ request()->routeIs('admin.incidents.*') ? 'active' : '' }}" href="{{ route('admin.incidents.index') }}">Incidents</a>
            <a class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">Reports</a>
            <a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">Settings</a>
        @endif
    </nav>
@endauth

<script>
    (() => {
        const root = document.documentElement;
        const loader = document.getElementById('app-loader');
        const body = document.body;
        const sidebar = document.getElementById('appSidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const themeToggle = document.getElementById('themeToggle');
        const themeToggleIcon = document.getElementById('themeToggleIcon');
        const notificationWrap = document.getElementById('notificationWrap');
        const notificationToggle = document.getElementById('notificationToggle');
        const notificationPanel = document.getElementById('notificationPanel');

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

        const getCurrentTheme = () => root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';

        const renderThemeToggle = () => {
            if (!themeToggle || !themeToggleIcon) return;
            const isDark = getCurrentTheme() === 'dark';
            themeToggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            themeToggleIcon.innerHTML = isDark ? sunIcon : moonIcon;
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
                setTheme(getCurrentTheme() === 'dark' ? 'light' : 'dark');
            });
        }

        const closeNotificationPanel = () => {
            if (!notificationPanel || !notificationToggle) return;
            notificationPanel.classList.remove('open');
            notificationToggle.setAttribute('aria-expanded', 'false');
        };

        if (notificationToggle && notificationPanel) {
            notificationToggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const nextOpenState = !notificationPanel.classList.contains('open');
                if (nextOpenState) {
                    notificationPanel.classList.add('open');
                    notificationToggle.setAttribute('aria-expanded', 'true');
                } else {
                    closeNotificationPanel();
                }
            });

            document.addEventListener('click', (event) => {
                if (!notificationWrap) return;
                if (!notificationWrap.contains(event.target)) {
                    closeNotificationPanel();
                }
            });
        }

        if (window.matchMedia) {
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            const onThemePreferenceChange = (event) => {
                let storedTheme = null;
                try {
                    storedTheme = localStorage.getItem('campus-theme');
                } catch (error) {
                    storedTheme = null;
                }
                if (storedTheme === 'dark' || storedTheme === 'light') {
                    return;
                }
                setTheme(event.matches ? 'dark' : 'light', false);
            };
            if (typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', onThemePreferenceChange);
            } else if (typeof mediaQuery.addListener === 'function') {
                mediaQuery.addListener(onThemePreferenceChange);
            }
        }

        const showLoader = () => {
            loader.classList.remove('hidden');
            body.classList.add('page-loading');
        };

        const hideLoader = () => {
            loader.classList.add('hidden');
            body.classList.remove('page-loading');
        };

        const openSidebar = () => {
            if (!sidebar) return;
            sidebar.classList.add('open');
            sidebarOverlay?.classList.add('show');
            sidebarToggle?.setAttribute('aria-expanded', 'true');
            body.style.overflow = window.innerWidth <= 980 ? 'hidden' : '';
        };

        const closeSidebar = () => {
            if (!sidebar) return;
            sidebar.classList.remove('open');
            sidebarOverlay?.classList.remove('show');
            sidebarToggle?.setAttribute('aria-expanded', 'false');
            body.style.overflow = body.classList.contains('page-loading') ? 'hidden' : '';
        };

        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                if (sidebar.classList.contains('open')) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', closeSidebar);
        }

        document.querySelectorAll('#appSidebar .nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 980) {
                    closeSidebar();
                }
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 980) {
                closeSidebar();
            }
        });

        // Initial page load
        window.addEventListener('load', () => {
            setTimeout(hideLoader, 300);
        });

        // Show loader for internal navigation
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link) return;
            if (link.target === '_blank') return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
            if (link.hasAttribute('data-no-loader')) return;

            const sameOrigin = link.origin === window.location.origin;
            if (!sameOrigin) return;

            showLoader();
        });

        // Show loader on form submits (except forms explicitly opted out)
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.hasAttribute('data-no-loader')) return;
            showLoader();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeNotificationPanel();
            }
        });

        // Hide loader for browser back/forward cache restores
        window.addEventListener('pageshow', () => {
            hideLoader();
        });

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

        const initPasswordToggles = () => {
            const passwordInputs = document.querySelectorAll('input[type="password"]:not([data-no-password-toggle])');
            passwordInputs.forEach((input) => {
                const parent = input.parentElement;
                if (!parent || parent.classList.contains('password-toggle-wrap') || input.dataset.toggleInitialized === '1') {
                    return;
                }

                const wrapper = document.createElement('div');
                wrapper.className = 'password-toggle-wrap';
                parent.insertBefore(wrapper, input);
                wrapper.appendChild(input);

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'password-toggle-btn';
                button.setAttribute('aria-label', 'Show password');
                button.setAttribute('aria-pressed', 'false');
                button.innerHTML = eyeIcon;
                wrapper.appendChild(button);

                input.dataset.toggleInitialized = '1';

                button.addEventListener('click', () => {
                    const shouldShow = input.type === 'password';
                    input.type = shouldShow ? 'text' : 'password';
                    button.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
                    button.setAttribute('aria-pressed', shouldShow ? 'true' : 'false');
                    button.innerHTML = shouldShow ? eyeOffIcon : eyeIcon;
                });
            });
        };

        initPasswordToggles();
    })();
</script>

@stack('scripts')
</body>
</html>
