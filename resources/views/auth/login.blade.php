<x-guest-layout>
    <main class="login-page">
        <section class="login-brand-panel" aria-label="Sistema de residuos solidos">
            <div class="login-brand-glow login-brand-glow--one"></div>
            <div class="login-brand-glow login-brand-glow--two"></div>

            <div class="login-brand-content">
                <a href="/" class="login-brand-mark" aria-label="Ir al inicio">
                    <svg viewBox="0 0 64 64" aria-hidden="true">
                        <path d="M32 7C18.2 7 7 18.2 7 32s11.2 25 25 25 25-11.2 25-25S45.8 7 32 7Zm0 8c9.4 0 17 7.6 17 17 0 7.1-4.4 13.2-10.6 15.7-.2-5.8-2.4-11.1-6.1-15.1-3.3-3.6-7.7-6.1-12.7-7.1A16.9 16.9 0 0 1 32 15Zm-17 17c0-1.1.1-2.1.3-3.1 6.9 1.3 12.9 5.1 16.8 10.3 2.7 3.6 4.1 7.9 4 12.4A17 17 0 0 1 15 32Z"/>
                        <path d="M26.8 22.1c2.2 1.3 4.1 3.1 5.5 5.2-1.9 1.6-3.5 3.6-4.8 5.8-2.1-3.8-5-7.1-8.4-9.6a17.3 17.3 0 0 1 7.7-1.4Z"/>
                    </svg>
                    <span>
                        <strong>RSU</strong>
                        <small>Gestión ambiental</small>
                    </span>
                </a>

                <div class="login-brand-copy">
                    <span class="login-kicker">Plataforma administrativa</span>
                    <h1>Gestionamos mejor.<br><span>Vivimos más limpios.</span></h1>
                    <p>Control operativo para optimizar la recolección y el seguimiento de residuos sólidos.</p>
                </div>

                <div class="login-brand-footer">
                    <div class="login-status-dot"></div>
                    <div>
                        <strong>Sistema operativo</strong>
                        <span>Acceso seguro y monitorizado</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="login-form-panel">
            <div class="login-mobile-brand">
                <div class="login-mobile-mark">
                    <svg viewBox="0 0 64 64" aria-hidden="true">
                        <path d="M32 7C18.2 7 7 18.2 7 32s11.2 25 25 25 25-11.2 25-25S45.8 7 32 7Zm0 8c9.4 0 17 7.6 17 17 0 7.1-4.4 13.2-10.6 15.7-.2-5.8-2.4-11.1-6.1-15.1-3.3-3.6-7.7-6.1-12.7-7.1A16.9 16.9 0 0 1 32 15Zm-17 17c0-1.1.1-2.1.3-3.1 6.9 1.3 12.9 5.1 16.8 10.3 2.7 3.6 4.1 7.9 4 12.4A17 17 0 0 1 15 32Z"/>
                    </svg>
                </div>
                <div>
                    <strong>RSU</strong>
                    <span>Gestión ambiental</span>
                </div>
            </div>

            <div class="login-form-wrap">
                <header class="login-form-header">
                    <span class="login-form-eyebrow">Acceso al sistema</span>
                    <h2>Bienvenido de nuevo</h2>
                    <p>Ingresa tus credenciales para continuar.</p>
                </header>

                <x-validation-errors class="login-errors" />

                @session('status')
                    <div class="login-status-message">
                        {{ $value }}
                    </div>
                @endsession

                <form method="POST" action="{{ route('login') }}" class="login-form">
                    @csrf

                    <div class="login-field">
                        <label for="email">Correo electrónico</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 5h18v14H3V5Zm2 2v.3l7 5.2 7-5.2V7H5Zm14 10V9.9l-7 5.2-7-5.2V17h14Z"/>
                            </svg>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="nombre@ejemplo.com"
                                required
                                autofocus
                                autocomplete="username"
                            />
                        </div>
                    </div>

                    <div class="login-field">
                        <div class="login-label-row">
                            <label for="password">Contraseña</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                            @endif
                        </div>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2ZM9 7a3 3 0 0 1 6 0v2H9V7Zm8 12H7v-8h10v8Zm-6-6h2v4h-2v-4Z"/>
                            </svg>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                placeholder="Ingresa tu contraseña"
                                required
                                autocomplete="current-password"
                            />
                            <button type="button" id="toggle-password" class="login-password-toggle" aria-label="Mostrar contraseña">
                                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 5c5.5 0 9.5 5.1 10.7 6.9.2.3.2.7 0 1C21.5 14.9 17.5 20 12 20S2.5 14.9 1.3 12.9c-.2-.3-.2-.7 0-1C2.5 10.1 6.5 5 12 5Zm0 2C8.1 7 5 10.2 3.4 12c1.6 1.8 4.7 5 8.6 5s7-3.2 8.6-5C19 10.2 15.9 7 12 7Zm0 2.2a2.8 2.8 0 1 1 0 5.6 2.8 2.8 0 0 1 0-5.6Zm0 2a.8.8 0 1 0 0 1.6.8.8 0 0 0 0-1.6Z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <label for="remember_me" class="login-remember">
                        <input id="remember_me" type="checkbox" name="remember" />
                        <span>Recordar mi sesión</span>
                    </label>

                    <button type="submit" class="login-submit">
                        <span>Iniciar sesión</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m13.2 5.3 6 6a1 1 0 0 1 0 1.4l-6 6-1.4-1.4 4.3-4.3H4v-2h12.1l-4.3-4.3 1.4-1.4Z"/>
                        </svg>
                    </button>
                </form>

                @if (Route::has('register'))
                    <div class="login-register">
                        <span>¿Aún no tienes una cuenta?</span>
                        <a href="{{ route('register') }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M15 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0-6a2 2 0 1 1 0 4 2 2 0 0 1 0-4ZM8 13a5 5 0 0 0-5 5v2h9v-2H5a3 3 0 0 1 3-3h3v-2H8Zm10 1v3h-3v2h3v3h2v-3h3v-2h-3v-3h-2Z"/>
                            </svg>
                            Crear usuario
                        </a>
                    </div>
                @endif

                <footer class="login-form-footer">
                    <span>© {{ date('Y') }} Sistema RSU</span>
                    <span>Uso institucional</span>
                </footer>
            </div>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('toggle-password');

        passwordToggle?.addEventListener('click', () => {
            const showing = passwordInput.type === 'text';
            passwordInput.type = showing ? 'password' : 'text';
            passwordToggle.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
        });
    </script>
</x-guest-layout>
