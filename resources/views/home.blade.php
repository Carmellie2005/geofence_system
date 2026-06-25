@extends('layouts.app')

@section('title', 'Campus Patrol Monitoring | Home')

@push('head')
    <style>
        .home-wrap {
            display: grid;
            gap: 16px;
            position: relative;
        }

        .home-hero {
            position: relative;
            overflow: hidden;
            padding: 28px;
            background:
                radial-gradient(circle at 9% 12%, rgba(14, 165, 233, 0.24), transparent 32%),
                radial-gradient(circle at 90% 4%, rgba(244, 114, 182, 0.18), transparent 36%),
                linear-gradient(130deg, rgba(255, 255, 255, 0.9), rgba(241, 248, 255, 0.96));
        }

        .home-hero:hover {
            transform: none;
        }

        .home-hero::before,
        .home-hero::after {
            content: '';
            position: absolute;
            border-radius: 999px;
            filter: blur(2px);
            pointer-events: none;
            z-index: 0;
        }

        .home-hero::before {
            width: 240px;
            height: 240px;
            right: -90px;
            top: -80px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.35), transparent 70%);
            animation: homeFloat 11s ease-in-out infinite;
        }

        .home-hero::after {
            width: 190px;
            height: 190px;
            left: -70px;
            bottom: -90px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.26), transparent 72%);
            animation: homeFloat 9s ease-in-out infinite reverse;
        }

        .home-hero-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
            gap: 18px;
            align-items: stretch;
        }

        .home-badge {
            margin: 0;
            width: fit-content;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid #bae6fd;
            background: rgba(240, 249, 255, 0.92);
            color: #0369a1;
            font-weight: 700;
            font-size: 0.72rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .home-badge::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #16a34a;
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.45);
            animation: homePulse 1.7s ease-out infinite;
        }

        .home-title {
            margin: 12px 0 0;
            max-width: 760px;
            font-size: clamp(1.7rem, 4.2vw, 2.7rem);
            line-height: 1.1;
            letter-spacing: 0.01em;
        }

        .home-lead {
            margin: 12px 0 0;
            max-width: 700px;
            color: #334155;
            font-size: 0.95rem;
            line-height: 1.68;
        }

        .home-actions {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .home-inline-link {
            border-radius: 12px;
            padding: 0 14px;
            min-height: 38px;
            border: 1px solid #d7e6f8;
            background: #f8fbff;
            color: #0f4c81;
            font-family: 'Outfit', sans-serif;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            transition: 150ms ease;
        }

        .home-inline-link:hover {
            border-color: #b3d9f8;
            background: #eff7ff;
            transform: translateY(-1px);
        }

        .home-chip-row {
            margin-top: 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
        }

        .home-chip {
            border: 1px solid #d7e6f8;
            background: #f8fbff;
            color: #1e3a5f;
            border-radius: 999px;
            padding: 6px 11px;
            font-size: 0.75rem;
            line-height: 1;
            white-space: nowrap;
        }

        .home-kpi-row {
            margin-top: 16px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 9px;
        }

        .home-kpi {
            border-radius: 14px;
            border: 1px solid #dbe7f7;
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(6px);
            padding: 10px;
            min-height: 74px;
            display: grid;
            align-content: center;
        }

        .home-kpi small {
            font-size: 0.72rem;
            color: #64748b;
        }

        .home-kpi strong {
            margin-top: 4px;
            font-family: 'Outfit', sans-serif;
            font-size: 1.16rem;
            letter-spacing: 0.01em;
            color: #0f172a;
        }

        .home-command {
            border-radius: 18px;
            border: 1px solid #d8e6f7;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            box-shadow: 0 18px 34px rgba(15, 23, 42, 0.14);
            padding: 14px;
            display: grid;
            gap: 12px;
            min-height: 100%;
        }

        .home-command-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .home-command-label {
            margin: 0;
            font-size: 0.7rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
        }

        .home-command-head h3 {
            margin: 4px 0 0;
            font-size: 1.04rem;
        }

        .home-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 0.72rem;
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            color: #166534;
            white-space: nowrap;
        }

        .home-live-pill i {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #16a34a;
            display: inline-block;
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.45);
            animation: homePulse 1.7s ease-out infinite;
        }

        .home-mini-map {
            position: relative;
            border-radius: 14px;
            border: 1px solid #d8e6f7;
            height: 130px;
            background:
                linear-gradient(160deg, rgba(224, 242, 254, 0.65), rgba(191, 219, 254, 0.45)),
                repeating-linear-gradient(90deg, rgba(148, 163, 184, 0.12), rgba(148, 163, 184, 0.12) 1px, transparent 1px, transparent 24px),
                repeating-linear-gradient(0deg, rgba(148, 163, 184, 0.11), rgba(148, 163, 184, 0.11) 1px, transparent 1px, transparent 24px);
            overflow: hidden;
        }

        .home-map-dot {
            position: absolute;
            width: 11px;
            height: 11px;
            border-radius: 999px;
            background: #0284c7;
            border: 2px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 0 0 7px rgba(14, 165, 233, 0.16);
        }

        .home-map-dot.a { top: 36%; left: 23%; }
        .home-map-dot.b { top: 54%; left: 47%; }
        .home-map-dot.c { top: 24%; left: 68%; }

        .home-map-trace {
            position: absolute;
            width: 40px;
            height: 40px;
            border-radius: 999px;
            border: 2px dashed rgba(3, 105, 161, 0.52);
            top: 48%;
            left: 41%;
            animation: homeTrace 2.3s ease-in-out infinite;
        }

        .home-command-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 7px;
        }

        .home-command-list li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border: 1px solid #e3edf9;
            border-radius: 11px;
            background: #f8fbff;
            padding: 8px 10px;
            font-size: 0.79rem;
            color: #334155;
        }

        .home-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            font-size: 0.72rem;
        }

        .home-status.ok { color: #166534; }
        .home-status.warn { color: #b45309; }

        .home-section {
            padding: 18px;
        }

        .home-section-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10px;
            margin-bottom: 12px;
        }

        .home-section-kicker {
            margin: 0;
            font-size: 0.7rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 700;
            color: #0284c7;
        }

        .home-section-title {
            margin: 6px 0 0;
            font-size: 1.22rem;
        }

        .home-section-note {
            margin: 0;
            color: #64748b;
            font-size: 0.82rem;
            line-height: 1.6;
            max-width: 600px;
        }

        .home-module-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .home-module-card {
            border-radius: 14px;
            border: 1px solid var(--line);
            background: var(--surface-soft);
            padding: 12px;
            transition: 160ms ease;
            position: relative;
            overflow: hidden;
        }

        .home-module-card::after {
            content: '';
            position: absolute;
            inset: auto -40% -45% auto;
            width: 120px;
            height: 120px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.17), transparent 70%);
            pointer-events: none;
        }

        .home-module-card:hover {
            transform: translateY(-2px);
            border-color: #bfdcf6;
            box-shadow: 0 14px 24px rgba(15, 23, 42, 0.08);
        }

        .home-module-icon {
            width: 30px;
            height: 30px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #bae6fd;
            background: #eff8ff;
            color: #0369a1;
        }

        .home-module-icon svg {
            width: 16px;
            height: 16px;
        }

        .home-module-card h3 {
            margin: 9px 0 0;
            font-size: 0.92rem;
        }

        .home-module-card p {
            margin: 5px 0 0;
            color: #64748b;
            font-size: 0.8rem;
            line-height: 1.58;
        }
        .home-flow-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
        }

        .home-flow-step {
            border-radius: 14px;
            border: 1px solid var(--line);
            background: var(--surface-soft);
            padding: 12px;
            position: relative;
        }

        .home-flow-step:not(:last-child)::after {
            content: '';
            position: absolute;
            right: -8px;
            top: 24px;
            width: 16px;
            height: 2px;
            background: #cbd5e1;
        }

        .home-flow-no {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.73rem;
            font-weight: 700;
            color: #0c4a6e;
            background: #dff4ff;
            border: 1px solid #bae6fd;
            font-family: 'Outfit', sans-serif;
        }

        .home-flow-step h3 {
            margin: 8px 0 0;
            font-size: 0.9rem;
        }

        .home-flow-step p {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 0.78rem;
            line-height: 1.56;
        }

        .home-perspective {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 11px;
        }

        .home-perspective-card {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface-soft);
            padding: 14px;
        }

        .home-perspective-card h3 {
            margin: 0;
            font-size: 0.96rem;
        }

        .home-list {
            margin: 9px 0 0;
            padding-left: 18px;
            color: #64748b;
            font-size: 0.82rem;
            line-height: 1.62;
        }

        .home-list li + li {
            margin-top: 4px;
        }

        .home-cta-band {
            margin-top: 12px;
            border: 1px solid #d7e6f8;
            border-radius: 14px;
            padding: 12px;
            background: linear-gradient(120deg, rgba(239, 248, 255, 0.9), rgba(248, 250, 252, 0.9));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .home-cta-band p {
            margin: 0;
            color: #334155;
            font-size: 0.83rem;
        }

        .home-team-footer {
            display: grid;
            gap: 10px;
            background: linear-gradient(120deg, #0f172a, #183253);
            color: #dbeafe;
            border-color: #304766;
            padding: 18px;
        }

        .home-team-head {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            align-items: baseline;
        }

        .home-team-head h2 {
            margin: 0;
            font-size: 1.04rem;
            color: #f8fafc;
        }

        .home-team-head span {
            color: #93c5fd;
            font-size: 0.78rem;
        }

        .home-team-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }

        .home-team-member {
            border: 1px solid rgba(147, 197, 253, 0.34);
            background: rgba(15, 23, 42, 0.3);
            border-radius: 12px;
            padding: 10px;
        }

        .home-team-member h3 {
            margin: 0;
            font-size: 0.88rem;
            color: #f8fafc;
        }

        .home-team-member p {
            margin: 4px 0 0;
            font-size: 0.76rem;
            color: #bfdbfe;
            line-height: 1.45;
        }

        .home-chatbot {
            position: fixed;
            right: 18px;
            bottom: 18px;
            z-index: 80;
            display: grid;
            justify-items: end;
            gap: 10px;
        }

        .home-chat-toggle {
            border: 0;
            border-radius: 999px;
            padding: 9px 14px 9px 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: #fff;
            background: linear-gradient(135deg, #0ea5e9, #2563eb);
            box-shadow: 0 14px 24px rgba(14, 116, 144, 0.34);
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
            font-size: 0.83rem;
            letter-spacing: 0.01em;
            transition: transform 160ms ease, box-shadow 160ms ease;
        }

        .home-chat-toggle:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 28px rgba(14, 116, 144, 0.4);
        }

        .home-chat-toggle:focus-visible {
            outline: none;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.3), 0 18px 28px rgba(14, 116, 144, 0.4);
        }

        .home-chat-toggle-logo {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.35);
            padding: 3px;
            object-fit: contain;
        }

        .home-chat-panel {
            width: min(360px, calc(100vw - 24px));
            height: min(560px, 74vh);
            border-radius: 18px;
            border: 1px solid #d8e6f7;
            background: #fff;
            box-shadow: 0 26px 40px rgba(15, 23, 42, 0.2);
            overflow: hidden;
            display: grid;
            grid-template-rows: auto 1fr auto auto;
            transform: translateY(10px) scale(0.98);
            opacity: 0;
            pointer-events: none;
            transition: opacity 180ms ease, transform 180ms ease;
        }

        .home-chat-panel.open {
            transform: translateY(0) scale(1);
            opacity: 1;
            pointer-events: auto;
        }

        .home-chat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 12px;
            border-bottom: 1px solid #dbe7f7;
            background: linear-gradient(120deg, #eff8ff, #f8fbff);
        }

        .home-chat-title-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .home-chat-title {
            margin: 0;
            font-size: 0.88rem;
            line-height: 1.2;
        }

        .home-chat-subtitle {
            margin: 1px 0 0;
            color: #64748b;
            font-size: 0.72rem;
            line-height: 1.2;
        }

        .home-chat-close {
            border: 1px solid #dbe7f7;
            background: #fff;
            color: #1e293b;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            line-height: 1;
        }

        .home-chat-messages {
            padding: 12px;
            overflow-y: auto;
            background: radial-gradient(circle at 20% 0, rgba(125, 211, 252, 0.2), transparent 40%), #f8fbff;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .home-chat-msg {
            max-width: 88%;
            border-radius: 12px;
            padding: 8px 10px;
            font-size: 0.78rem;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .home-chat-msg.bot {
            align-self: flex-start;
            border: 1px solid #dbe7f7;
            background: #fff;
            color: #1e293b;
        }

        .home-chat-msg.user {
            align-self: flex-end;
            border: 1px solid #0ea5e9;
            background: linear-gradient(130deg, #0ea5e9, #2563eb);
            color: #fff;
        }
        .home-chat-typing {
            align-self: flex-start;
            border: 1px solid #dbe7f7;
            background: #fff;
            border-radius: 12px;
            padding: 8px 10px;
            display: inline-flex;
            gap: 4px;
        }

        .home-chat-typing span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #94a3b8;
            animation: homeChatTyping 0.9s ease-in-out infinite;
        }

        .home-chat-typing span:nth-child(2) {
            animation-delay: 0.12s;
        }

        .home-chat-typing span:nth-child(3) {
            animation-delay: 0.24s;
        }

        .home-chat-quick-row {
            border-top: 1px solid #e2ecf8;
            padding: 8px 10px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            background: #fff;
        }

        .home-chat-quick {
            border: 1px solid #d7e6f8;
            background: #f8fbff;
            color: #0f4c81;
            border-radius: 999px;
            font-size: 0.7rem;
            padding: 5px 9px;
            cursor: pointer;
            transition: background 120ms ease, transform 120ms ease;
        }

        .home-chat-quick:hover {
            background: #eef6ff;
            transform: translateY(-1px);
        }

        .home-chat-form {
            border-top: 1px solid #e2ecf8;
            padding: 9px 10px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 7px;
            background: #fff;
        }

        .home-chat-input {
            width: 100%;
            border: 1px solid #dbe7f7;
            border-radius: 10px;
            padding: 9px 10px;
            font: inherit;
            font-size: 0.79rem;
            color: #0f172a;
            background: #f8fbff;
        }

        .home-chat-input:focus {
            outline: none;
            border-color: #7dd3fc;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        .home-chat-send {
            border: 0;
            border-radius: 10px;
            padding: 0 12px;
            background: linear-gradient(130deg, #0ea5e9, #2563eb);
            color: #fff;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-size: 0.77rem;
            font-weight: 600;
            min-height: 36px;
        }

        .home-chat-send:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .reveal {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 560ms ease, transform 560ms ease;
        }

        .reveal.in {
            opacity: 1;
            transform: none;
        }

        .reveal.delay-1 { transition-delay: 80ms; }
        .reveal.delay-2 { transition-delay: 160ms; }
        .reveal.delay-3 { transition-delay: 240ms; }

        @keyframes homeChatTyping {
            0%, 100% { transform: translateY(0); opacity: 0.45; }
            50% { transform: translateY(-3px); opacity: 1; }
        }

        @keyframes homePulse {
            0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.45); }
            100% { box-shadow: 0 0 0 12px rgba(22, 163, 74, 0); }
        }

        @keyframes homeFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes homeTrace {
            0%, 100% { transform: scale(0.9); opacity: 0.7; }
            50% { transform: scale(1.15); opacity: 0.25; }
        }

        html[data-theme='dark'] .home-hero {
            background:
                radial-gradient(circle at 9% 12%, rgba(14, 165, 233, 0.26), transparent 32%),
                radial-gradient(circle at 90% 4%, rgba(244, 114, 182, 0.16), transparent 36%),
                linear-gradient(130deg, rgba(15, 23, 42, 0.95), rgba(13, 25, 46, 0.95));
        }

        html[data-theme='dark'] .home-badge {
            background: rgba(12, 29, 53, 0.9);
            border-color: #1f4d77;
            color: #7dd3fc;
        }

        html[data-theme='dark'] .home-lead {
            color: #cbd5e1;
        }

        html[data-theme='dark'] .home-kpi,
        html[data-theme='dark'] .home-command,
        html[data-theme='dark'] .home-flow-step,
        html[data-theme='dark'] .home-perspective-card,
        html[data-theme='dark'] .home-module-card {
            background: #111f38;
            border-color: #253a5c;
        }

        html[data-theme='dark'] .home-kpi strong,
        html[data-theme='dark'] .home-module-card h3,
        html[data-theme='dark'] .home-flow-step h3,
        html[data-theme='dark'] .home-perspective-card h3,
        html[data-theme='dark'] .home-command-head h3 {
            color: #e2e8f0;
        }

        html[data-theme='dark'] .home-chip,
        html[data-theme='dark'] .home-command-list li,
        html[data-theme='dark'] .home-cta-band {
            background: #10223f;
            border-color: #2a3f62;
            color: #cbd5e1;
        }

        html[data-theme='dark'] .home-mini-map {
            border-color: #2a3f62;
            background:
                linear-gradient(160deg, rgba(15, 34, 62, 0.85), rgba(17, 35, 67, 0.92)),
                repeating-linear-gradient(90deg, rgba(148, 163, 184, 0.15), rgba(148, 163, 184, 0.15) 1px, transparent 1px, transparent 24px),
                repeating-linear-gradient(0deg, rgba(148, 163, 184, 0.15), rgba(148, 163, 184, 0.15) 1px, transparent 1px, transparent 24px);
        }

        html[data-theme='dark'] .home-module-icon {
            border-color: #1f4d77;
            background: #10375a;
            color: #7dd3fc;
        }

        html[data-theme='dark'] .home-section-kicker {
            color: #7dd3fc;
        }

        html[data-theme='dark'] .home-flow-no {
            color: #e0f2fe;
            background: #10375a;
            border-color: #1f4d77;
        }

        html[data-theme='dark'] .home-team-footer {
            background: linear-gradient(120deg, #0b1220, #12263f);
            border-color: #2a3e5d;
        }

        html[data-theme='dark'] .home-chat-panel {
            border-color: #24344f;
            background: #0f172a;
            box-shadow: 0 26px 40px rgba(2, 6, 23, 0.46);
        }
        html[data-theme='dark'] .home-chat-head {
            border-bottom-color: #24344f;
            background: linear-gradient(120deg, #11213c, #101b32);
        }

        html[data-theme='dark'] .home-chat-close {
            border-color: #2a3a59;
            background: #12223f;
            color: #dbeafe;
        }

        html[data-theme='dark'] .home-chat-messages {
            background: radial-gradient(circle at 20% 0, rgba(56, 189, 248, 0.16), transparent 40%), #0f1b33;
        }

        html[data-theme='dark'] .home-chat-msg.bot,
        html[data-theme='dark'] .home-chat-typing {
            border-color: #2a3a59;
            background: #12223f;
            color: #dbeafe;
        }

        html[data-theme='dark'] .home-chat-quick-row,
        html[data-theme='dark'] .home-chat-form {
            border-top-color: #22314d;
            background: #0f172a;
        }

        html[data-theme='dark'] .home-chat-quick {
            border-color: #2a3f62;
            background: #11243f;
            color: #bae6fd;
        }

        html[data-theme='dark'] .home-chat-quick:hover {
            background: #163056;
        }

        html[data-theme='dark'] .home-chat-input {
            border-color: #2a3a59;
            background: #12223f;
            color: #e2e8f0;
        }

        @media (max-width: 1100px) {
            .home-hero-grid,
            .home-module-grid,
            .home-flow-grid,
            .home-perspective,
            .home-team-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .home-flow-step:nth-child(2n)::after {
                display: none;
            }
        }

        @media (max-width: 760px) {
            .home-hero {
                padding: 20px;
            }

            .home-hero-grid,
            .home-module-grid,
            .home-flow-grid,
            .home-perspective,
            .home-team-grid,
            .home-kpi-row {
                grid-template-columns: 1fr;
            }

            .home-flow-step::after {
                display: none;
            }

            .home-cta-band {
                align-items: flex-start;
            }
        }

        @media (max-width: 620px) {
            .home-chatbot {
                right: 10px;
                bottom: 10px;
            }

            .home-chat-panel {
                width: min(96vw, 360px);
                height: min(70vh, 540px);
            }
        }
    </style>
@endpush

@section('content')
    <div class="home-wrap">
        <section class="panel home-hero reveal">
            <div class="home-hero-grid">
                <div>
                    <p class="home-badge">Campus Security Operations</p>
                    <h1 class="home-title">Advanced web patrol monitoring with geofence enforcement, visual evidence, and real-time oversight.</h1>
                    <p class="home-lead">
                        Built for campus deployment: guards verify checkpoints via QR + GPS polygon geofence, submit checklist and incidents with image proof, and supervisors monitor trends through a modern command dashboard.
                    </p>
                    <div class="home-actions">
                        <a href="{{ route('login') }}" class="btn">Login to Dashboard</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary">Register Guard</a>
                        <a href="#concepts" class="home-inline-link">Explore System Concepts</a>
                    </div>
                    <div class="home-chip-row">
                        <span class="home-chip">Polygon Geofence Only</span>
                        <span class="home-chip">QR + GPS Verification</span>
                        <span class="home-chip">Pre-scan Selfie Ready</span>
                        <span class="home-chip">Mobile and Desktop</span>
                    </div>
                    <div class="home-kpi-row">
                        <article class="home-kpi">
                            <small>Campus Buildings</small>
                            <strong data-counter="11">11</strong>
                        </article>
                        <article class="home-kpi">
                            <small>Core Modules</small>
                            <strong data-counter="9">9</strong>
                        </article>
                        <article class="home-kpi">
                            <small>User Roles</small>
                            <strong data-counter="2">2</strong>
                        </article>
                    </div>
                </div>

                <aside class="home-command" aria-label="Command Preview">
                    <div class="home-command-head">
                        <div>
                            <p class="home-command-label">Command Preview</p>
                            <h3>Live Patrol Control</h3>
                        </div>
                        <span class="home-live-pill"><i></i>System Active</span>
                    </div>
                    <div class="home-mini-map" aria-hidden="true">
                        <span class="home-map-dot a"></span>
                        <span class="home-map-dot b"></span>
                        <span class="home-map-dot c"></span>
                        <span class="home-map-trace"></span>
                    </div>
                    <ul class="home-command-list">
                        <li>
                            <span>Location Permission</span>
                            <span class="home-status ok">Granted</span>
                        </li>
                        <li>
                            <span>Geofence Validation</span>
                            <span class="home-status ok">Polygon Enabled</span>
                        </li>
                        <li>
                            <span>Patrol Readiness</span>
                            <span class="home-status warn">Awaiting Scan</span>
                        </li>
                        <li>
                            <span>Incident Evidence Upload</span>
                            <span class="home-status ok">Available</span>
                        </li>
                    </ul>
                </aside>
            </div>
        </section>

        <section id="concepts" class="panel home-section reveal delay-1">
            <div class="home-section-head">
                <div>
                    <p class="home-section-kicker">Capability Matrix</p>
                    <h2 class="home-section-title">Key Concepts Powering The System</h2>
                </div>
                <p class="home-section-note">Designed as a complete workflow from checkpoint verification to reporting, analytics, and administrative control.</p>
            </div>

            <div class="home-module-grid">
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M7 5h10v14H7zM9 9h6M9 13h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <h3>QR + GPS Checkpoint Verification</h3>
                    <p>Each scan captures guard coordinates and verifies physical presence before patrol logging.</p>
                </article>
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 6h16v12H4zM8 10l2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <h3>Polygon Geofence Management</h3>
                    <p>Supervisors can draw and edit building boundaries to enforce exact scanning zones.</p>
                </article>
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 18h16M7 15v-6a5 5 0 0 1 10 0v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <h3>Role-Based Secure Access</h3>
                    <p>Supervisor and guard interfaces are isolated by middleware and route protection.</p>
                </article>
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 7h18M6 11h12M8 15h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <h3>Patrol Checklist Workflow</h3>
                    <p>After valid scans, guards complete checkpoint condition checks and area clear status.</p>
                </article>
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 18V6m5 12V9m5 9v-5m5 5V4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <h3>Incident Analytics and Trends</h3>
                    <p>Frequency-based analytics reveal top categories, repeated locations, and reporting patterns.</p>
                </article>
                <article class="home-module-card">
                    <span class="home-module-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M5 12a7 7 0 0 1 14 0v5H5z" stroke="currentColor" stroke-width="1.8"/><path d="M9 17v2m6-2v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </span>
                    <h3>AI Assistant Support</h3>
                    <p>Integrated assistant handles casual chat and system guidance for users in real time.</p>
                </article>
            </div>
        </section>
        <section class="panel home-section reveal delay-2">
            <div class="home-section-head">
                <div>
                    <p class="home-section-kicker">Patrol Lifecycle</p>
                    <h2 class="home-section-title">From Arrival to Verified Log</h2>
                </div>
                <p class="home-section-note">A structured patrol sequence keeps records consistent, auditable, and harder to bypass.</p>
            </div>

            <div class="home-flow-grid">
                <article class="home-flow-step">
                    <span class="home-flow-no">1</span>
                    <h3>Sign In</h3>
                    <p>Guard opens the web app and signs in using assigned account credentials.</p>
                </article>
                <article class="home-flow-step">
                    <span class="home-flow-no">2</span>
                    <h3>Checkpoint Scan</h3>
                    <p>Mobile browser camera reads the checkpoint QR code on location.</p>
                </article>
                <article class="home-flow-step">
                    <span class="home-flow-no">3</span>
                    <h3>Capture GPS</h3>
                    <p>System requests location access and fetches live latitude and longitude.</p>
                </article>
                <article class="home-flow-step">
                    <span class="home-flow-no">4</span>
                    <h3>Validate Zone</h3>
                    <p>Coordinates are checked against the assigned building polygon geofence.</p>
                </article>
                <article class="home-flow-step">
                    <span class="home-flow-no">5</span>
                    <h3>Record + Follow-up</h3>
                    <p>Valid log is saved, checklist is enabled, and incidents can be submitted.</p>
                </article>
            </div>
        </section>

        <section class="panel home-section reveal delay-3">
            <div class="home-section-head">
                <div>
                    <p class="home-section-kicker">Operational Value</p>
                    <h2 class="home-section-title">Designed for Both Supervisors and Guards</h2>
                </div>
            </div>

            <div class="home-perspective">
                <article class="home-perspective-card">
                    <h3>Supervisor Experience</h3>
                    <ul class="home-list">
                        <li>Manage guards, checkpoints, schedules, and geofence boundaries from one dashboard.</li>
                        <li>Review valid and invalid scan logs with timestamp, distance, and map context.</li>
                        <li>Generate filtered patrol and incident reports for documentation and audits.</li>
                    </ul>
                </article>
                <article class="home-perspective-card">
                    <h3>Guard Experience</h3>
                    <ul class="home-list">
                        <li>Mobile-friendly interface for scanning, checklist submission, and incident reports.</li>
                        <li>Quick feedback on scan success or rejection based on geofence validation.</li>
                        <li>Access to personal patrol history and submitted incident status anytime.</li>
                    </ul>
                </article>
            </div>

            <div class="home-cta-band">
                <p><strong>Ready to run the system?</strong> Start with guard registration or go straight to login for supervisor monitoring.</p>
                <div class="home-actions">
                    <a href="{{ route('login') }}" class="btn">Open Login</a>
                    <a href="{{ route('register') }}" class="btn btn-secondary">Create Guard Account</a>
                </div>
            </div>
        </section>

        <footer class="panel home-team-footer reveal delay-3">
            @php
                $teamMembers = [
                    ['name' => 'Carmela Hernandez', 'role' => 'Lead Programmer / Team Leader'],
                    ['name' => 'Member 2', 'role' => 'Backend Developer'],
                    ['name' => 'Member 3', 'role' => 'Frontend / UI Developer'],
                    ['name' => 'Member 4', 'role' => 'QA / Documentation'],
                ];
            @endphp

            <div class="home-team-head">
                <h2>Capstone Project Team</h2>
                <span>&copy; {{ now()->year }} Campus Patrol Monitoring System</span>
            </div>

            <div class="home-team-grid">
                @foreach ($teamMembers as $member)
                    <article class="home-team-member">
                        <h3>{{ $member['name'] }}</h3>
                        <p>{{ $member['role'] }}</p>
                    </article>
                @endforeach
            </div>
        </footer>

        <div class="home-chatbot" id="homeChatbot" data-chat-endpoint="{{ route('home.chat') }}">
            <section id="homeChatPanel" class="home-chat-panel" aria-live="polite" aria-label="Campus Patrol Assistant">
                <header class="home-chat-head">
                    <div class="home-chat-title-wrap">
                        <img src="{{ asset('assets/capstone-logo.png') }}" alt="Campus Patrol Logo" class="home-chat-toggle-logo">
                        <div>
                            <h3 class="home-chat-title">Campus Patrol AI Assistant</h3>
                            <p class="home-chat-subtitle">System help + light casual chat</p>
                        </div>
                    </div>
                    <button id="homeChatClose" type="button" class="home-chat-close" aria-label="Close chat">&times;</button>
                </header>

                <div id="homeChatMessages" class="home-chat-messages">
                    <article class="home-chat-msg bot">Hello. We can do light casual chat too, then I can help with login, QR scanning, geofence, schedules, incidents, analytics, and reports.</article>
                </div>

                <div class="home-chat-quick-row">
                    <button type="button" class="home-chat-quick" data-question="How do I scan a checkpoint?">Scan flow</button>
                    <button type="button" class="home-chat-quick" data-question="How does geofence validation work?">Geofence logic</button>
                    <button type="button" class="home-chat-quick" data-question="How can a guard create an account?">Guard registration</button>
                    <button type="button" class="home-chat-quick" data-question="Can you explain the supervisor dashboard?">Supervisor dashboard</button>
                </div>

                <form id="homeChatForm" class="home-chat-form" data-no-loader>
                    <input
                        id="homeChatInput"
                        class="home-chat-input"
                        type="text"
                        maxlength="500"
                        autocomplete="off"
                        placeholder="Type your question..."
                        aria-label="Chat question"
                    >
                    <button id="homeChatSend" type="submit" class="home-chat-send">Send</button>
                </form>
            </section>

            <button id="homeChatToggle" class="home-chat-toggle" type="button" aria-expanded="false" aria-controls="homeChatPanel">
                <img src="{{ asset('assets/capstone-logo.png') }}" alt="" class="home-chat-toggle-logo" aria-hidden="true">
                Ask Patrol AI
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const items = document.querySelectorAll('.reveal');
            if (!items.length) return;

            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('in');
                    obs.unobserve(entry.target);
                });
            }, { threshold: 0.14 });

            items.forEach((item) => observer.observe(item));
        })();

        (() => {
            const counters = document.querySelectorAll('[data-counter]');
            if (!counters.length) return;

            const animateCounter = (node) => {
                const target = Number(node.getAttribute('data-counter'));
                if (!Number.isFinite(target) || target < 0) return;

                const start = performance.now();
                const duration = 900;

                const tick = (now) => {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(target * eased);
                    node.textContent = String(current);
                    if (progress < 1) {
                        requestAnimationFrame(tick);
                    }
                };

                requestAnimationFrame(tick);
            };

            const counterObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    animateCounter(entry.target);
                    obs.unobserve(entry.target);
                });
            }, { threshold: 0.5 });

            counters.forEach((counter) => counterObserver.observe(counter));
        })();
        (() => {
            const chatbot = document.getElementById('homeChatbot');
            if (!chatbot) return;

            const endpoint = chatbot.dataset.chatEndpoint;
            const panel = document.getElementById('homeChatPanel');
            const toggle = document.getElementById('homeChatToggle');
            const closeBtn = document.getElementById('homeChatClose');
            const form = document.getElementById('homeChatForm');
            const input = document.getElementById('homeChatInput');
            const sendBtn = document.getElementById('homeChatSend');
            const messages = document.getElementById('homeChatMessages');
            const quickButtons = chatbot.querySelectorAll('.home-chat-quick');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (!panel || !toggle || !form || !input || !sendBtn || !messages || !endpoint || !csrfToken) {
                return;
            }

            let pendingRequest = false;

            const setOpen = (open) => {
                panel.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    input.focus();
                }
            };

            const addMessage = (role, text) => {
                const bubble = document.createElement('article');
                bubble.className = `home-chat-msg ${role}`;
                bubble.textContent = text;
                messages.appendChild(bubble);
                messages.scrollTop = messages.scrollHeight;
            };

            const addTypingIndicator = () => {
                const indicator = document.createElement('div');
                indicator.className = 'home-chat-typing';
                indicator.setAttribute('aria-hidden', 'true');
                indicator.innerHTML = '<span></span><span></span><span></span>';
                messages.appendChild(indicator);
                messages.scrollTop = messages.scrollHeight;
                return indicator;
            };

            const askAssistant = async (question) => {
                if (pendingRequest) return;

                const prompt = question.trim();
                if (prompt.length < 2) return;

                addMessage('user', prompt);
                pendingRequest = true;
                sendBtn.disabled = true;
                input.disabled = true;

                const typingIndicator = addTypingIndicator();

                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ message: prompt }),
                    });

                    let data = {};
                    try {
                        data = await response.json();
                    } catch (error) {
                        data = {};
                    }

                    const reply = typeof data.reply === 'string'
                        ? data.reply
                        : 'Unable to process that request right now. Please try again.';

                    addMessage('bot', reply);
                } catch (error) {
                    addMessage('bot', 'Connection issue. Please retry your system-related question.');
                } finally {
                    typingIndicator.remove();
                    pendingRequest = false;
                    sendBtn.disabled = false;
                    input.disabled = false;
                    input.focus();
                }
            };

            toggle.addEventListener('click', () => {
                setOpen(!panel.classList.contains('open'));
            });

            closeBtn?.addEventListener('click', () => {
                setOpen(false);
            });

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const question = input.value;
                input.value = '';
                askAssistant(question);
            });

            quickButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const question = button.getAttribute('data-question') || '';
                    if (question !== '') {
                        setOpen(true);
                        askAssistant(question);
                    }
                });
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
        })();
    </script>
@endpush
