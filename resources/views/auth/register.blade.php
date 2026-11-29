<x-guest-layout>
    <main class="login-page register-page">
        <section class="login-brand-panel" aria-label="Sistema de residuos solidos">
            <div class="login-brand-glow login-brand-glow--one"></div>
            <div class="login-brand-glow login-brand-glow--two"></div>

            <div class="login-brand-content">
                <a href="/" class="login-brand-mark" aria-label="Ir al inicio">
                    <svg viewBox="0 0 64 64" aria-hidden="true">
                        <path d="M32 7C18.2 7 7 18.2 7 32s11.2 25 25 25 25-11.2 25-25S45.8 7 32 7Zm0 8c9.4 0 17 7.6 17 17 0 7.1-4.4 13.2-10.6 15.7-.2-5.8-2.4-11.1-6.1-15.1-3.3-3.6-7.7-6.1-12.7-7.1A16.9 16.9 0 0 1 32 15Zm-17 17c0-1.1.1-2.1.3-3.1 6.9 1.3 12.9 5.1 16.8 10.3 2.7 3.6 4.1 7.9 4 12.4A17 17 0 0 1 15 32Z"/>
                    </svg>
                    <span>
                        <strong>RSU</strong>
                        <small>Gestión ambiental</small>
                    </span>
                </a>

                <div class="login-brand-copy">
                    <span class="login-kicker">Nuevo integrante</span>
                    <h1>Crea tu cuenta.<br><span>Impulsa el cambio.</span></h1>
                    <p>Únete a la plataforma para participar en la gestión eficiente de los residuos sólidos.</p>
                </div>

                <div class="login-brand-footer">
                    <div class="login-status-dot"></div>
                    <div>
                        <strong>Registro protegido</strong>
                        <span>Validación segura de información</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="login-form-panel register-form-panel">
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

            <div class="login-form-wrap register-form-wrap">
                <header class="login-form-header register-form-header">
                    <span class="login-form-eyebrow">Registro de usuario</span>
                    <h2>Crea tu cuenta</h2>
                    <p>Completa tus datos para solicitar el acceso.</p>
                </header>

                <x-validation-errors class="login-errors" />

                <form method="POST" action="{{ route('register') }}" class="login-form register-form">
                    @csrf

                    <div class="login-field">
                        <label for="name">Nombre completo</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0-8a3 3 0 1 1 0 6 3 3 0 0 1 0-6ZM4 22a8 8 0 0 1 16 0h-2a6 6 0 0 0-12 0H4Z"/>
                            </svg>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Ej. Juan Pérez" required autofocus autocomplete="name">
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="email">Correo electrónico</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 5h18v14H3V5Zm2 2v.3l7 5.2 7-5.2V7H5Zm14 10V9.9l-7 5.2-7-5.2V17h14Z"/>
                            </svg>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nombre@ejemplo.com" required autocomplete="username">
                        </div>
                    </div>

                    <div class="register-password-grid">
                        <div class="login-field">
                            <label for="password">Contraseña</label>
                            <div class="login-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2ZM9 7a3 3 0 0 1 6 0v2H9V7Zm8 12H7v-8h10v8Z"/>
                                </svg>
                                <input id="password" type="password" name="password" placeholder="Mínimo 8 caracteres" required autocomplete="new-password">
                                <button type="button" class="login-password-toggle" data-password-toggle="password" aria-label="Mostrar contraseña">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5c5.5 0 9.5 5.1 10.7 6.9.2.3.2.7 0 1C21.5 14.9 17.5 20 12 20S2.5 14.9 1.3 12.9c-.2-.3-.2-.7 0-1C2.5 10.1 6.5 5 12 5Zm0 2C8.1 7 5 10.2 3.4 12c1.6 1.8 4.7 5 8.6 5s7-3.2 8.6-5C19 10.2 15.9 7 12 7Zm0 2.2a2.8 2.8 0 1 1 0 5.6 2.8 2.8 0 0 1 0-5.6Z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="login-field">
                            <label for="password_confirmation">Confirmar contraseña</label>
                            <div class="login-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2ZM9 7a3 3 0 0 1 6 0v2H9V7Zm8 12H7v-8h10v8Z"/>
                                </svg>
                                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repite tu contraseña" required autocomplete="new-password">
                                <button type="button" class="login-password-toggle" data-password-toggle="password_confirmation" aria-label="Mostrar contraseña">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5c5.5 0 9.5 5.1 10.7 6.9.2.3.2.7 0 1C21.5 14.9 17.5 20 12 20S2.5 14.9 1.3 12.9c-.2-.3-.2-.7 0-1C2.5 10.1 6.5 5 12 5Zm0 2C8.1 7 5 10.2 3.4 12c1.6 1.8 4.7 5 8.6 5s7-3.2 8.6-5C19 10.2 15.9 7 12 7Zm0 2.2a2.8 2.8 0 1 1 0 5.6 2.8 2.8 0 0 1 0-5.6Z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                        <label for="terms" class="login-remember register-terms">
                            <input type="checkbox" name="terms" id="terms" required>
                            <span>
                                Acepto los
                                <a href="{{ route('terms.show') }}" target="_blank">términos de servicio</a>
                                y la
                                <a href="{{ route('policy.show') }}" target="_blank">política de privacidad</a>.
                            </span>
                        </label>
                    @endif

                    <button type="submit" class="login-submit">
                        <span>Crear cuenta</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m13.2 5.3 6 6a1 1 0 0 1 0 1.4l-6 6-1.4-1.4 4.3-4.3H4v-2h12.1l-4.3-4.3 1.4-1.4Z"/>
                        </svg>
                    </button>
                </form>

                <div class="login-register register-login-link">
                    <span>¿Ya tienes una cuenta?</span>
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                </div>

                <footer class="login-form-footer">
                    <span>© {{ date('Y') }} Sistema RSU</span>
                    <span>Uso institucional</span>
                </footer>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = document.getElementById(toggle.dataset.passwordToggle);
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
            });
        });
    </script>
</x-guest-layout>
