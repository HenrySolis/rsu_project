<x-layouts.auth title="Confirmar contraseña">
    <h2>Zona segura</h2>
    <p class="sub">Confirme su contraseña para continuar.</p>

    <form method="POST" action="{{ route('password.confirm') }}" data-once>
        @csrf
        <div class="field">
            <label for="password">Contraseña</label>
            <div class="input-wrap">
                <i class="bi bi-lock lead-icon"></i>
                <input id="password" type="password" name="password" required autocomplete="current-password" autofocus class="{{ $errors->has('password') ? 'invalid' : '' }}">
                <button type="button" class="toggle-pass" data-toggle-pass="password" aria-label="Mostrar u ocultar"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')<div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>@enderror
        </div>
        <button type="submit" class="btn-auth">Confirmar</button>
    </form>
</x-layouts.auth>
