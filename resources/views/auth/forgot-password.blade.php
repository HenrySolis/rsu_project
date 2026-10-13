<x-layouts.auth title="Recuperar contraseña">
    <h2>Recuperar contraseña</h2>
    <p class="sub">Indique su correo y le enviaremos un enlace para restablecerla.</p>

    @session('status')
        <div class="alert-box success"><i class="bi bi-check-circle-fill"></i><span>{{ $value }}</span></div>
    @endsession

    <form method="POST" action="{{ route('password.email') }}" data-once>
        @csrf
        <div class="field">
            <label for="email">Correo electrónico</label>
            <div class="input-wrap">
                <i class="bi bi-envelope lead-icon"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ $errors->has('email') ? 'invalid' : '' }}">
            </div>
            @error('email')
                <div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>
            @enderror
        </div>
        <button type="submit" class="btn-auth">Enviar enlace</button>
        <div class="auth-foot"><a class="link" href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> Volver a iniciar sesión</a></div>
    </form>
</x-layouts.auth>
