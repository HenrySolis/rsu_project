<x-layouts.auth title="Iniciar sesión">
    <h2>Bienvenido</h2>
    <p class="sub">Ingrese con su correo y contraseña para acceder al sistema.</p>

    @session('status')
        <div class="alert-box success"><i class="bi bi-check-circle-fill"></i><span>{{ $value }}</span></div>
    @endsession

    @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
        <div class="alert-box danger"><i class="bi bi-exclamation-triangle-fill"></i><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-once novalidate>
        @csrf

        <div class="field">
            <label for="email">Correo electrónico</label>
            <div class="input-wrap">
                <i class="bi bi-envelope lead-icon"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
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
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    placeholder="Ingrese su contraseña" class="{{ $errors->has('password') ? 'invalid' : '' }}">
                <button type="button" class="toggle-pass" data-toggle-pass="password" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')
                <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @enderror
        </div>

        <div class="row-between">
            <label class="check" for="remember_me">
                <input type="checkbox" id="remember_me" name="remember" value="1" @checked(old('remember'))>
                Mantener sesión activa
            </label>
            @if (Route::has('password.request'))
                <a class="link" href="{{ route('password.request') }}">¿Olvidó su contraseña?</a>
            @endif
        </div>

        <button type="submit" class="btn-auth">Iniciar sesión</button>

        @if (Route::has('register'))
            <div class="auth-alt">¿No tiene una cuenta? <a class="link" href="{{ route('register') }}">Regístrese</a></div>
        @endif
    </form>
</x-layouts.auth>
