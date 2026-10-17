<x-layouts.auth title="Crear cuenta">
    <h2>Crear cuenta</h2>
    <p class="sub">Complete sus datos para registrarse en el sistema.</p>

    @if ($errors->any() && ! $errors->hasAny(['name', 'email', 'password']))
        <div class="alert-box danger"><i class="bi bi-exclamation-triangle-fill"></i><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="POST" action="{{ route('register') }}" data-once>
        @csrf

        <div class="field">
            <label for="name">Nombre completo</label>
            <div class="input-wrap">
                <i class="bi bi-person lead-icon"></i>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus maxlength="255"
                    autocomplete="name" placeholder="Nombres y apellidos" class="{{ $errors->has('name') ? 'invalid' : '' }}">
            </div>
            @error('name')
                <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @enderror
        </div>

        <div class="field">
            <label for="email">Correo electrónico</label>
            <div class="input-wrap">
                <i class="bi bi-envelope lead-icon"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"
                    autocomplete="username" placeholder="usuario@municipalidad.gob.pe" class="{{ $errors->has('email') ? 'invalid' : '' }}">
            </div>
            @error('email')
                <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @enderror
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
            <div class="input-wrap">
                <i class="bi bi-lock lead-icon"></i>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"
                    placeholder="Mínimo 8 caracteres" class="{{ $errors->has('password') ? 'invalid' : '' }}">
                <button type="button" class="toggle-pass" data-toggle-pass="password" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye"></i></button>
            </div>
            <div class="strength" id="strength"><span></span><span></span><span></span><span></span></div>
            <div class="strength-label" id="strengthLabel">Use mayúsculas, números y símbolos para mayor seguridad.</div>
            @error('password')
                <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmar contraseña</label>
            <div class="input-wrap">
                <i class="bi bi-lock-fill lead-icon"></i>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                    autocomplete="new-password" placeholder="Repita la contraseña">
                <button type="button" class="toggle-pass" data-toggle-pass="password_confirmation" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye"></i></button>
            </div>
            <div class="error-text" id="matchError" style="display:none"><i class="bi bi-exclamation-circle"></i><span>Las contraseñas no coinciden.</span></div>
        </div>

        @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
            <div class="field">
                <label class="check" for="terms">
                    <input type="checkbox" name="terms" id="terms" required>
                    <span>Acepto los <a class="link" target="_blank" href="{{ route('terms.show') }}">términos de servicio</a>
                        y la <a class="link" target="_blank" href="{{ route('policy.show') }}">política de privacidad</a></span>
                </label>
                @error('terms')
                    <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
                @enderror
            </div>
        @endif

        <button type="submit" class="btn-auth" id="btnRegister">Registrarme</button>

        <div class="auth-alt">¿Ya tiene una cuenta? <a class="link" href="{{ route('login') }}">Iniciar sesión</a></div>
    </form>

    @push('scripts')
        <script>
            (function () {
                var pass = document.getElementById('password');
                var conf = document.getElementById('password_confirmation');
                var bar = document.getElementById('strength');
                var label = document.getElementById('strengthLabel');
                var mismatch = document.getElementById('matchError');
                var names = ['Muy débil', 'Débil', 'Aceptable', 'Fuerte'];

                function score(v) {
                    var s = 0;
                    if (v.length >= 8) { s++; }
                    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { s++; }
                    if (/\d/.test(v)) { s++; }
                    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) { s++; }
                    return v.length ? Math.max(1, s) : 0;
                }

                function checkMatch() {
                    var bad = conf.value.length > 0 && conf.value !== pass.value;
                    mismatch.style.display = bad ? 'flex' : 'none';
                    conf.classList.toggle('invalid', bad);
                    return !bad;
                }

                pass.addEventListener('input', function () {
                    var s = score(pass.value);
                    bar.className = 'strength' + (s ? ' s' + s : '');
                    label.textContent = s ? 'Seguridad: ' + names[s - 1] : 'Use mayúsculas, números y símbolos para mayor seguridad.';
                    checkMatch();
                });
                conf.addEventListener('input', checkMatch);

                document.querySelector('form[data-once]').addEventListener('submit', function (e) {
                    if (!checkMatch()) { e.preventDefault(); conf.focus(); }
                }, true);
            })();
        </script>
    @endpush
</x-layouts.auth>
