<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Acceso' }} · {{ config('rsu.municipality') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-rsu.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/source-sans-3/index.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rsu-auth.css') }}">
</head>
<body class="rsu-auth">
    <main class="auth-shell">
        <aside class="auth-brand">
            <div class="brand-top">
                <img src="{{ asset('images/logo-rsu.svg') }}" alt="Logo RSU">
                <div>
                    <strong>Sistema RSU</strong>
                    <span>{{ config('rsu.municipality') }}</span>
                </div>
            </div>

            <div>
                <h1>Gestión inteligente de residuos sólidos urbanos</h1>
                <p class="lead">Planifique rutas, controle la flota y administre al personal de recolección para una ciudad más limpia.</p>
                <ul>
                    <li><i class="bi bi-truck-front"></i> Control de vehículos y mantenimiento</li>
                    <li><i class="bi bi-people"></i> Personal, contratos y asistencia</li>
                    <li><i class="bi bi-geo-alt"></i> Zonas, rutas y programación</li>
                </ul>
            </div>

            <div class="brand-foot">© {{ now()->year }} {{ config('rsu.municipality') }}</div>
        </aside>

        <section class="auth-panel">
            <div class="auth-card">
                <div class="card-logo"><img src="{{ asset('images/logo-rsu.svg') }}" alt="Logo RSU"></div>
                {{ $slot }}
                <div class="auth-foot">Sistema de Gestión de Residuos Sólidos Urbanos</div>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-pass'));
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
            });
        });
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                var b = form.querySelector('button[type=submit]');
                if (b) { b.disabled = true; b.textContent = 'Procesando...'; }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
