<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('auth_title', 'AgendaYa')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,300..900;1,300..900&family=Schibsted+Grotesk:wght@400..700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            --paper: #F4EEE1;
            --paper-dark: #E9DFC9;
            --ink: #1B2030;
            --ink-soft: #4E5266;
            --terracotta: #C1502E;
            --terracotta-dark: #9A3D21;
            --terracotta-light: #E2A584;
            --sage-dark: #3F5447;
            --danger: #B3261E;
            --border: rgba(27, 32, 48, 0.15);
            --font-head: 'Fraunces', serif;
            --font-body: 'Schibsted Grotesk', sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: var(--font-body);
            color: var(--ink);
            background: var(--paper);
            overflow-x: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image: radial-gradient(circle, rgba(27, 32, 48, 0.14) 1px, transparent 1px);
            background-size: 22px 22px;
            z-index: -1;
        }

        .auth-nav {
            width: min(1120px, calc(100% - 32px));
            margin: 20px auto 0;
            height: 70px;
            border-radius: 14px;
            border: 2px solid var(--ink);
            background: var(--paper);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
        }

        .nav-logo {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: var(--ink);
            font-family: var(--font-head);
            font-size: 1.4rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .nav-logo::before {
            content: 'A';
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid var(--ink);
            background: var(--terracotta);
            color: var(--paper);
            font-size: 0.95rem;
            font-weight: 700;
        }

        .nav-logo span { color: var(--terracotta-dark); }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .back-link {
            text-decoration: none;
            font-size: 0.9rem;
            color: var(--ink-soft);
            padding: 10px 12px;
            border-radius: 8px;
            transition: color 0.2s ease, background 0.2s ease;
        }

        .back-link:hover {
            color: var(--terracotta-dark);
            background: var(--paper-dark);
        }

        .btn-ghost {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            border: 2px solid var(--ink);
            color: var(--ink);
            font-weight: 600;
            font-size: 0.88rem;
            padding: 9px 16px;
            border-radius: 999px;
            transition: all 0.2s ease;
        }

        .btn-ghost:hover {
            background: var(--ink);
            color: var(--paper);
        }

        .auth-main {
            width: min(1120px, calc(100% - 32px));
            margin: 26px auto 40px;
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            gap: 22px;
            align-items: stretch;
        }

        .auth-card,
        .auth-panel {
            border-radius: 20px;
        }

        .auth-card {
            border: 2px solid var(--ink);
            background: var(--paper);
            padding: 34px 32px;
        }

        .tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--paper);
            color: var(--ink-soft);
            padding: 6px 12px;
            font-size: 0.7rem;
            letter-spacing: 0.13em;
            text-transform: uppercase;
            font-weight: 600;
        }

        .tag::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--terracotta);
        }

        .auth-card h1 {
            margin: 16px 0 10px;
            font-family: var(--font-head);
            font-weight: 500;
            font-size: clamp(1.95rem, 3vw, 2.55rem);
            line-height: 1.1;
            letter-spacing: -0.01em;
            color: var(--ink);
        }

        .auth-subtitle {
            margin: 0 0 26px;
            color: var(--ink-soft);
            font-size: 1rem;
            line-height: 1.6;
            max-width: 560px;
        }

        .status-banner {
            margin: 0 0 18px;
            border: 1px solid var(--sage-dark);
            background: var(--paper-dark);
            color: var(--sage-dark);
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 0.92rem;
            font-weight: 500;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field label {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--ink);
        }

        .field input {
            width: 100%;
            border: 2px solid var(--border);
            border-radius: 10px;
            background: var(--paper);
            color: var(--ink);
            font-size: 0.95rem;
            padding: 12px 14px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .field input::placeholder {
            color: rgba(78, 82, 102, 0.6);
        }

        .field input:focus {
            border-color: var(--terracotta);
            box-shadow: 0 0 0 3px rgba(193, 80, 46, 0.15);
        }

        .field-error {
            margin: 0;
            color: var(--danger);
            font-size: 0.82rem;
        }

        .form-meta {
            margin-top: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }

        .checkbox-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--ink-soft);
            font-size: 0.88rem;
        }

        .checkbox-wrap input {
            width: 16px;
            height: 16px;
            accent-color: var(--terracotta);
        }

        .text-link {
            color: var(--terracotta-dark);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
        }

        .text-link:hover { text-decoration: underline; }

        .btn-primary {
            margin-top: 8px;
            border: 2px solid var(--ink);
            border-radius: 999px;
            background: var(--ink);
            color: var(--paper);
            font-family: var(--font-body);
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            padding: 13px 16px;
            transition: transform 0.15s ease, background 0.2s ease, border-color 0.2s ease;
        }

        .btn-primary:hover {
            background: var(--terracotta-dark);
            border-color: var(--terracotta-dark);
            transform: translateY(-1px);
        }

        .foot-note {
            margin: 18px 0 0;
            color: var(--ink-soft);
            font-size: 0.92rem;
        }

        .foot-note a {
            color: var(--terracotta-dark);
            text-decoration: none;
            font-weight: 600;
        }

        .foot-note a:hover { text-decoration: underline; }

        .auth-panel {
            position: relative;
            overflow: hidden;
            border: 2px solid var(--ink);
            background: var(--ink);
            background-image: radial-gradient(circle, rgba(244, 238, 225, 0.12) 1px, transparent 1px);
            background-size: 22px 22px;
            padding: 38px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-panel h2 {
            margin: 0;
            font-family: var(--font-head);
            font-style: italic;
            font-weight: 500;
            font-size: clamp(1.45rem, 2vw, 2.05rem);
            line-height: 1.25;
            letter-spacing: -0.01em;
            color: var(--paper);
            position: relative;
            z-index: 1;
        }

        .auth-panel p {
            position: relative;
            z-index: 1;
            margin: 14px 0 24px;
            color: rgba(244, 238, 225, 0.7);
            line-height: 1.7;
            font-size: 0.96rem;
            max-width: 36ch;
        }

        .benefits {
            position: relative;
            z-index: 1;
            margin: 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 12px;
        }

        .benefits li {
            border: 1px solid rgba(244, 238, 225, 0.18);
            border-radius: 11px;
            background: rgba(244, 238, 225, 0.06);
            padding: 11px 12px 11px 34px;
            font-size: 0.9rem;
            color: rgba(244, 238, 225, 0.92);
            position: relative;
        }

        .benefits li::before {
            content: '✓';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--terracotta-light);
            font-weight: 700;
        }

        @media (max-width: 980px) {
            .auth-main {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .auth-panel {
                order: -1;
            }
        }

        @media (max-width: 680px) {
            .auth-nav {
                height: auto;
                gap: 10px;
                align-items: flex-start;
                flex-direction: column;
                padding: 14px;
            }

            .nav-actions {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
            }

            .auth-card,
            .auth-panel {
                padding: 24px 18px;
                border-radius: 16px;
            }

            .auth-main {
                width: calc(100% - 20px);
                margin-top: 16px;
            }
        }
    </style>
</head>
<body>
    <header class="auth-nav">
        <a href="{{ url('/') }}" class="nav-logo">Agenda<span>Ya</span></a>
        <div class="nav-actions">
            <a href="{{ url('/') }}" class="back-link">Volver al inicio</a>
            @yield('nav_action')
        </div>
    </header>

    <main class="auth-main">
        <section class="auth-card">
            <span class="tag">@yield('tag', 'Acceso seguro')</span>
            <h1>@yield('title')</h1>
            <p class="auth-subtitle">@yield('subtitle')</p>

            @php
                $authStatusMessages = [
                    'passwords.sent' => 'Te enviamos un enlace para restablecer tu contraseña a tu correo.',
                    'passwords.reset' => 'Tu contraseña se restableció correctamente.',
                    'verification-link-sent' => 'Te enviamos un nuevo enlace de verificación a tu correo.',
                ];
            @endphp
            @if (session('status'))
                <div class="status-banner">{{ $authStatusMessages[session('status')] ?? session('status') }}</div>
            @endif

            @yield('content')
        </section>

        <aside class="auth-panel">
            <h2>@yield('aside_title', 'Más reservas, menos fricción operativa')</h2>
            <p>@yield('aside_text', 'Administra todo desde un solo panel y mantén una experiencia profesional para tu equipo y tus clientes en cada cita.')</p>
            <ul class="benefits">
                @hasSection('aside_points')
                    @yield('aside_points')
                @else
                    <li>Agenda online activa 24/7 en cualquier dispositivo.</li>
                    <li>Recordatorios automáticos para reducir ausencias.</li>
                    <li>Control de equipo, horarios y rendimiento.</li>
                @endif
            </ul>
        </aside>
    </main>
</body>
</html>
