<x-layouts.auth title="Verificación en dos pasos">
    <h2>Verificación en dos pasos</h2>
    <p class="sub" id="tfHint">Ingrese el código de su aplicación de autenticación.</p>

    <form method="POST" action="{{ route('two-factor.login') }}" data-once>
        @csrf
        <div class="field" id="tfCode">
            <label for="code">Código</label>
            <div class="input-wrap">
                <i class="bi bi-shield-lock lead-icon"></i>
                <input id="code" type="text" inputmode="numeric" name="code" autofocus autocomplete="one-time-code" class="{{ $errors->has('code') ? 'invalid' : '' }}">
            </div>
            @error('code')<div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>@enderror
        </div>
        <div class="field" id="tfRecovery" style="display:none">
            <label for="recovery_code">Código de recuperación</label>
            <div class="input-wrap">
                <i class="bi bi-key lead-icon"></i>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="one-time-code" class="{{ $errors->has('recovery_code') ? 'invalid' : '' }}">
            </div>
            @error('recovery_code')<div class="error-text"><i class="bi bi-exclamation-circle"></i><span>{{ $message }}</span></div>@enderror
        </div>
        <div class="row-between">
            <a href="#" class="link" id="tfSwitch">Usar un código de recuperación</a>
        </div>
        <button type="submit" class="btn-auth">Verificar</button>
    </form>

    @push('scripts')
        <script>
            (function () {
                var recovery = false;
                document.getElementById('tfSwitch').addEventListener('click', function (e) {
                    e.preventDefault();
                    recovery = !recovery;
                    document.getElementById('tfCode').style.display = recovery ? 'none' : '';
                    document.getElementById('tfRecovery').style.display = recovery ? '' : 'none';
                    this.textContent = recovery ? 'Usar un código de autenticación' : 'Usar un código de recuperación';
                    document.getElementById(recovery ? 'recovery_code' : 'code').focus();
                });
            })();
        </script>
    @endpush
</x-layouts.auth>
