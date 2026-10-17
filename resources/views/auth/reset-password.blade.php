<x-layouts.auth title="Nueva contraseña">
    <h2>Nueva contraseña</h2>
    <p class="sub">Elija una contraseña segura para su cuenta.</p>

    <form method="POST" action="{{ route('password.update') }}" data-once>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <label for="email">Correo electrónico</label>
            <div class="input-wrap">
                <i class="bi bi-envelope lead-icon"></i>
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" class="{{ $errors->has('email') ? 'invalid' : '' }}">
            </div>
            @error('email')<div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>@enderror
        </div>
        <div class="field">
            <label for="password">Nueva contraseña</label>
            <div class="input-wrap">
                <i class="bi bi-lock lead-icon"></i>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="{{ $errors->has('password') ? 'invalid' : '' }}">
                <button type="button" class="toggle-pass" data-toggle-pass="password" aria-label="Mostrar u ocultar"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')<div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmar contraseña</label>
            <div class="input-wrap">
                <i class="bi bi-lock-fill lead-icon"></i>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="btn-auth">Restablecer contraseña</button>
    </form>
</x-layouts.auth>
