<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Marcación de asistencia · Sistema RSU</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-rsu.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/source-sans-3/index.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simple-keyboard@3.7.98/build/css/index.css">

    <style>
        :root {
            --blue: #0b5cad;
            --blue-dark: #072f57;
            --blue-deep: #084680;
            --green: #16a34a;
            --green-light: #4ade80;
            --blue-soft: #e0edfa;
            --ink: #0f172a;
            --paper: #f1f5f9;
            --card: #ffffff;
            --line: #dbe3ee;
            --muted: #64748b;
            --in: #16a34a;
            --out: #0b5cad;
            --danger: #dc2626;
            --radius: 22px;
        }

        * { box-sizing: border-box; }
        html, body { min-height: 100%; }

        body {
            margin: 0;
            font-family: 'Source Sans 3', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--paper);
            color: var(--ink);
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        .stage {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(360px, 5fr) 7fr;
            grid-template-rows: 1fr auto;
        }

        /* ================= Panel del reloj ================= */
        .clock-panel {
            position: relative;
            isolation: isolate;
            background: linear-gradient(145deg, var(--blue-dark), var(--blue));
            color: #fff;
            padding: 2.25rem 2.75rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        /* Anillos decorativos */
        .clock-panel::before {
            content: '';
            position: absolute;
            z-index: -1;
            width: 780px; height: 780px;
            right: -380px; bottom: -300px;
            border-radius: 50%;
            background:
                radial-gradient(circle, transparent 0 38%, rgba(255,255,255,.05) 38.2% 38.8%, transparent 39% 52%,
                rgba(255,255,255,.05) 52.2% 52.8%, transparent 53% 66%, rgba(74,222,128,.16) 66.2% 66.8%, transparent 67%);
        }

        /* Franja de seguridad */
        .clock-panel::after {
            content: '';
            position: absolute;
            left: 0; right: 0; bottom: 0;
            height: 8px;
            background: linear-gradient(90deg, var(--green), var(--blue));
        }

        .brand { display: flex; align-items: center; gap: .9rem; }
        .brand-mark {
            width: 54px; height: 54px;
            border-radius: 15px;
            box-shadow: 0 10px 24px -10px rgba(0,0,0,.55);
        }
        .brand-mark img { width: 100%; height: 100%; display: block; }
        .brand-name { font-family: 'Source Sans 3', system-ui, sans-serif; font-weight: 700; font-size: 1.8rem; line-height: 1; letter-spacing: .02em; }
        .brand-sub { font-size: .92rem; opacity: .72; margin-top: .15rem; }

        .live-chip {
            display: inline-flex; align-items: center; gap: .5rem;
            margin-top: 1.5rem;
            padding: .35rem .85rem;
            border: 1px solid rgba(255,255,255,.2);
            background: rgba(255,255,255,.07);
            border-radius: 99px;
            font-size: .88rem;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .live-dot { width: 9px; height: 9px; border-radius: 50%; background: #3ddc84; box-shadow: 0 0 0 0 rgba(61,220,132,.6); animation: pulse 2s infinite; }

        .clock-body { padding: 1rem 0 1.5rem; }

        .clock-time {
            font-family: 'Source Sans 3', system-ui, sans-serif;
            font-weight: 600;
            font-size: clamp(4.5rem, 10vw, 9rem);
            line-height: .92;
            letter-spacing: -.01em;
            font-variant-numeric: tabular-nums;
            text-shadow: 0 10px 40px rgba(0,0,0,.25);
        }
        .clock-time .secs { color: var(--green-light); font-size: .5em; margin-left: .15em; }
        .clock-time .ampm { font-size: .3em; margin-left: .3em; opacity: .75; letter-spacing: .04em; }

        .clock-date { font-size: 1.4rem; margin-top: .7rem; opacity: .92; }

        .shift {
            margin-top: 2rem;
            max-width: 440px;
            padding: 1.1rem 1.25rem 1.2rem;
            border: 1px solid rgba(255,255,255,.16);
            background: rgba(255,255,255,.07);
            backdrop-filter: blur(6px);
            border-radius: 18px;
        }
        .shift-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .75rem; }
        .shift-name { font-weight: 600; font-size: 1.15rem; display: flex; align-items: center; gap: .55rem; }
        .shift-name i { color: var(--green-light); font-size: 1.25rem; }
        .shift-range { font-size: .95rem; opacity: .8; font-variant-numeric: tabular-nums; }
        .shift-track { height: 10px; border-radius: 99px; background: rgba(255,255,255,.16); overflow: hidden; }
        .shift-bar { height: 100%; width: 0; background: linear-gradient(90deg, var(--green), var(--green-light)); border-radius: 99px; transition: width 1s linear; }
        .shift-left { margin-top: .6rem; font-size: .92rem; opacity: .75; }

        .clock-foot { font-size: .88rem; opacity: .55; letter-spacing: .03em; }

        /* ================= Panel del formulario ================= */
        .form-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 1.25rem 2.75rem 2rem;
            background:
                radial-gradient(circle at 1px 1px, rgba(15,23,42,.07) 1px, transparent 0) 0 0 / 22px 22px,
                var(--paper);
        }

        .form-top { display: flex; justify-content: flex-end; gap: .6rem; }
        .icon-btn {
            width: 50px; height: 50px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--muted);
            border-radius: 14px;
            font-size: 1.25rem;
            cursor: pointer;
            display: grid; place-items: center;
            transition: color .15s, border-color .15s, transform .08s;
        }
        .icon-btn:hover { color: var(--ink); border-color: var(--muted); }
        .icon-btn:active { transform: scale(.94); }

        .form-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 1rem 0; }

        .mark-card {
            position: relative;
            width: 100%;
            max-width: 540px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 2.6rem 2.6rem 2.2rem;
            box-shadow: 0 1px 0 rgba(15,23,42,.04), 0 30px 60px -30px rgba(15,23,42,.35);
        }
        .mark-card::before {
            content: '';
            position: absolute; left: 2.6rem; right: 2.6rem; top: -1px;
            height: 5px;
            border-radius: 0 0 8px 8px;
            background: linear-gradient(90deg, var(--green), var(--blue));
        }

        .card-icon {
            width: 68px; height: 68px;
            display: grid; place-items: center;
            border-radius: 20px;
            background: var(--blue-soft);
            color: var(--blue);
            font-size: 2rem;
            margin-bottom: 1.1rem;
        }

        .mark-card h1 {
            font-family: 'Source Sans 3', system-ui, sans-serif;
            font-weight: 700;
            font-size: 2.7rem;
            line-height: 1;
            margin: 0 0 .45rem;
        }
        .mark-card .lead-text { color: var(--muted); margin: 0 0 1.75rem; font-size: 1.05rem; line-height: 1.4; }

        .field { margin-bottom: 1.3rem; }
        .field-row { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: .45rem; }
        .field label { font-weight: 600; font-size: 1.05rem; }
        .counter { font-size: .95rem; color: var(--muted); font-variant-numeric: tabular-nums; }
        .counter.ok { color: var(--in); font-weight: 600; }

        .input-box { position: relative; }
        .lead-icon {
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
            font-size: 1.45rem; color: #8a99a3; pointer-events: none; z-index: 1;
            transition: color .15s;
        }
        .input-box:focus-within .lead-icon { color: var(--blue); }

        .kiosk-input {
            width: 100%;
            height: 70px;
            border: 2px solid var(--line);
            border-radius: 16px;
            padding: 0 1rem 0 3.4rem;
            font: 600 1.85rem 'Source Sans 3', system-ui, sans-serif;
            letter-spacing: .18em;
            color: var(--ink);
            background: #f8fafc;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        .kiosk-input::placeholder { letter-spacing: .02em; font-weight: 500; font-size: 1.15rem; color: #98a6af; }
        .kiosk-input:focus { background: #fff; border-color: var(--blue); box-shadow: 0 0 0 4px rgba(11,92,173,.14); }
        .kiosk-input.invalid { border-color: var(--danger); box-shadow: 0 0 0 4px rgba(220,38,38,.12); animation: shake .3s; }
        #password { padding-right: 66px; }

        .dni-progress { height: 4px; border-radius: 4px; background: #e6ecef; margin-top: .6rem; overflow: hidden; }
        .dni-progress span { display: block; height: 100%; width: 0; background: var(--blue); border-radius: 4px; transition: width .15s, background .15s; }
        .dni-progress.ok span { background: var(--in); }

        .toggle-pass {
            position: absolute; top: 9px; right: 9px;
            width: 52px; height: 52px;
            border: 0; background: transparent;
            color: var(--muted);
            font-size: 1.4rem;
            border-radius: 12px;
            cursor: pointer;
        }
        .toggle-pass:hover { background: var(--paper); color: var(--ink); }

        .field-error { display: none; color: var(--danger); font-size: .95rem; margin-top: .45rem; font-weight: 500; }
        .field-error.show { display: flex; align-items: center; gap: .35rem; }

        .btn-mark {
            width: 100%;
            height: 76px;
            margin-top: .6rem;
            border: 0;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--blue), var(--blue-deep));
            color: #fff;
            font: 700 clamp(1.3rem, 5vw, 1.6rem) 'Source Sans 3', system-ui, sans-serif;
            white-space: nowrap;
            letter-spacing: .03em;
            text-transform: uppercase;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: .7rem;
            box-shadow: 0 14px 26px -14px rgba(11,92,173,.9), inset 0 -3px 0 rgba(0,0,0,.12);
            transition: filter .15s, transform .08s;
        }
        .btn-mark:hover { filter: brightness(.96); }
        .btn-mark:active { transform: translateY(1px) scale(.99); }
        .btn-mark:disabled { opacity: .65; cursor: progress; }
        .btn-mark i { font-size: 1.6rem; }

        .hint { display: flex; align-items: center; justify-content: center; gap: .45rem; color: var(--muted); font-size: .95rem; margin: 1.2rem 0 0; }

        /* ================= Teclado virtual ================= */
        #keyboard-container {
            display: none;
            grid-column: 1 / -1;
            background: #dfe6ea;
            padding: .75rem 1.5rem 1rem;
            border-top: 1px solid var(--line);
        }
        #keyboard-container .simple-keyboard { max-width: 1200px; margin: 0 auto; background: transparent; }
        .hg-theme-default .hg-button { height: 56px; font-size: 1.15rem; border-radius: 10px; }

        /* ================= Confirmación ================= */
        #success-screen {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: #fff;
            padding: 2rem;
            overflow: hidden;
        }
        #success-screen::before {
            content: '';
            position: absolute; inset: 0; z-index: -1;
            background: radial-gradient(circle at 50% 38%, rgba(255,255,255,.22), transparent 55%);
        }
        #success-screen.is-entrada { background: linear-gradient(160deg, #1bb457, #0f7a36); }
        #success-screen.is-salida { background: linear-gradient(160deg, #0b5cad, #072f57); }
        #success-screen.show { display: flex; animation: pop .35s ease-out; }

        .photo-wrap { position: relative; margin-bottom: 2.6rem; }
        .photo-wrap::before, .photo-wrap::after {
            content: ''; position: absolute; inset: -14px; border-radius: 50%;
            border: 3px solid rgba(255,255,255,.55);
            animation: ring 2s ease-out infinite;
        }
        .photo-wrap::after { animation-delay: 1s; }
        .success-photo {
            position: relative;
            width: 230px; height: 230px;
            object-fit: cover;
            border-radius: 50%;
            border: 8px solid rgba(255,255,255,.96);
            box-shadow: 0 24px 50px -20px rgba(0,0,0,.55);
            background: #fff;
            display: block;
        }
        .success-badge {
            position: absolute; right: 2px; bottom: 8px;
            width: 62px; height: 62px;
            display: grid; place-items: center;
            border-radius: 50%;
            background: #fff;
            font-size: 2rem;
            box-shadow: 0 8px 20px -6px rgba(0,0,0,.4);
            animation: badge .5s .15s cubic-bezier(.2,1.6,.4,1) both;
        }
        #success-screen.is-entrada .success-badge { color: var(--in); }
        #success-screen.is-salida .success-badge { color: var(--out); }

        .success-greet { font-size: 1.3rem; opacity: .9; margin-bottom: .2rem; }
        .success-name { font-family: 'Source Sans 3', system-ui, sans-serif; font-weight: 700; font-size: clamp(2.4rem, 6vw, 4.2rem); line-height: 1.05; margin: 0; }
        .mark-type {
            display: inline-flex; align-items: center; gap: .55rem;
            margin-top: 1rem; padding: .5rem 1.3rem;
            background: rgba(255,255,255,.2);
            border: 1px solid rgba(255,255,255,.4);
            border-radius: 99px;
            font-size: 1.35rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase;
        }
        .success-time {
            font-family: 'Source Sans 3', system-ui, sans-serif;
            font-weight: 600;
            font-size: clamp(3.5rem, 9vw, 6.5rem);
            line-height: 1;
            margin-top: 1rem;
            font-variant-numeric: tabular-nums;
        }
        .success-shift { font-size: 1.1rem; opacity: .85; margin-top: .3rem; }
        .success-timer { position: absolute; left: 0; right: 0; bottom: 0; height: 10px; background: rgba(255,255,255,.3); }
        .success-timer span { display: block; height: 100%; width: 100%; background: #fff; transform-origin: left; }
        #success-screen.show .success-timer span { animation: drain 4s linear forwards; }

        @keyframes pop { from { opacity: 0; transform: scale(.97); } to { opacity: 1; transform: scale(1); } }
        @keyframes drain { from { transform: scaleX(1); } to { transform: scaleX(0); } }
        @keyframes ring { from { transform: scale(.95); opacity: .8; } to { transform: scale(1.25); opacity: 0; } }
        @keyframes badge { from { transform: scale(0); } to { transform: scale(1); } }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(61,220,132,.6); } 70% { box-shadow: 0 0 0 10px rgba(61,220,132,0); } 100% { box-shadow: 0 0 0 0 rgba(61,220,132,0); } }
        @keyframes shake { 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }

        :focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }

        /* ================= Pantallas angostas ================= */
        @media (max-width: 900px) {
            .stage { grid-template-columns: 1fr; grid-template-rows: auto 1fr auto; }
            .clock-panel { padding: 1.5rem 1.5rem 2.25rem; }
            .live-chip { margin-top: 1rem; }
            .clock-body { padding: .75rem 0 1rem; }
            .shift { margin-top: 1.25rem; }
            .clock-foot { display: none; }
            .form-panel { padding: 1rem 1.25rem 2rem; }
            .mark-card { padding: 2rem 1.5rem 1.75rem; }
            .mark-card::before { left: 1.5rem; right: 1.5rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            #success-screen.show, #success-screen.show .success-timer span,
            .photo-wrap::before, .photo-wrap::after, .success-badge, .live-dot, .kiosk-input.invalid { animation: none; }
            .shift-bar { transition: none; }
        }
    </style>
</head>
<body>

    <main class="stage">

        <!-- Reloj y turno -->
        <section class="clock-panel" aria-label="Hora actual">
            <div>
                <div class="brand">
                    <div class="brand-mark"><img src="{{ asset('images/logo-rsu.svg') }}" alt="Logo RSU"></div>
                    <div>
                        <div class="brand-name">Sistema RSU</div>
                        <div class="brand-sub">Municipalidad Distrital de José Leonardo Ortiz</div>
                    </div>
                </div>
                <div class="live-chip"><span class="live-dot"></span> Marcación en línea</div>
            </div>

            <div class="clock-body">
                <div class="clock-time" id="clock-time" aria-live="off">
                    <span id="clock-hm">--:--</span><span class="secs" id="clock-secs">--</span><span class="ampm" id="clock-ampm"></span>
                </div>
                <div class="clock-date" id="clock-date"></div>

                <div class="shift">
                    <div class="shift-head">
                        <span class="shift-name"><i class="bi" id="shift-icon"></i><span id="shift-name">Turno</span></span>
                        <span class="shift-range" id="shift-range"></span>
                    </div>
                    <div class="shift-track"><div class="shift-bar" id="shift-bar"></div></div>
                    <div class="shift-left" id="shift-left"></div>
                </div>
            </div>

            <div class="clock-foot">Sistema de Gestión de Residuos Sólidos Urbanos</div>
        </section>

        <!-- Formulario -->
        <section class="form-panel" id="form-screen">
            <div class="form-top">
                <button type="button" class="icon-btn" id="btnFullscreen" aria-label="Pantalla completa">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>
                <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#settingsModal" aria-label="Ajustes del kiosco">
                    <i class="bi bi-gear-fill"></i>
                </button>
            </div>

            <div class="form-wrap">
                <div class="mark-card">
                    <div class="card-icon"><i class="bi bi-person-check-fill"></i></div>
                    <h1>Marcar asistencia</h1>
                    <p class="lead-text">Ingrese su DNI y contraseña. El sistema registra si es entrada o salida.</p>

                    <form id="kiosk-form" novalidate>
                        <div class="field">
                            <div class="field-row">
                                <label for="dni">DNI</label>
                                <span class="counter" id="dni-counter">0 de 8 dígitos</span>
                            </div>
                            <div class="input-box">
                                <i class="bi bi-person-vcard lead-icon"></i>
                                <input type="text" class="kiosk-input" id="dni" inputmode="numeric" maxlength="8"
                                       placeholder="8 dígitos" autocomplete="off" readonly>
                            </div>
                            <div class="dni-progress" id="dni-progress"><span></span></div>
                            <div class="field-error" id="dni-error"><i class="bi bi-exclamation-circle"></i><b>El DNI debe tener 8 dígitos.</b></div>
                        </div>

                        <div class="field">
                            <div class="field-row">
                                <label for="password">Contraseña</label>
                            </div>
                            <div class="input-box">
                                <i class="bi bi-lock lead-icon"></i>
                                <input type="password" class="kiosk-input" id="password" maxlength="60"
                                       placeholder="Su contraseña" autocomplete="new-password" readonly>
                                <button type="button" class="toggle-pass" id="togglePass" aria-label="Mostrar u ocultar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="field-error" id="password-error"><i class="bi bi-exclamation-circle"></i><b>Ingrese su contraseña.</b></div>
                        </div>

                        <button type="submit" class="btn-mark" id="btnSubmit">
                            <i class="bi bi-fingerprint"></i><span>Marcar asistencia</span>
                        </button>
                    </form>

                    <p class="hint"><i class="bi bi-info-circle"></i> ¿Olvidó su contraseña? Pídala a Recursos Humanos.</p>
                </div>
            </div>
        </section>

        <!-- Teclado virtual -->
        <div id="keyboard-container">
            <div class="simple-keyboard"></div>
        </div>
    </main>

    <!-- Confirmación -->
    <div id="success-screen" role="status" aria-live="polite">
        <div class="photo-wrap">
            <img src="" id="success-photo" class="success-photo" alt="Foto del personal">
            <div class="success-badge"><i class="bi bi-check-lg" id="success-badge-icon"></i></div>
        </div>
        <div class="success-greet" id="success-greet"></div>
        <h2 id="success-name" class="success-name"></h2>
        <div class="mark-type"><i class="bi" id="success-type-icon"></i><span id="success-type"></span></div>
        <div class="success-time" id="success-time"></div>
        <div class="success-shift" id="success-shift"></div>
        <div class="success-timer"><span></span></div>
    </div>

    <!-- Ajustes -->
    <div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsTitle">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content" style="border-radius:16px">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="settingsTitle">Ajustes del kiosco</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="toggleKeyboard" style="width: 44px; height: 24px;">
                        <label class="form-check-label ms-2 fw-bold" for="toggleKeyboard">Teclado en pantalla</label>
                    </div>
                    <small class="text-muted d-block mt-2">Actívelo en pantallas táctiles. Se recuerda en este navegador.</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-keyboard@3.7.98/build/index.js"></script>

    <script>
        // Turnos: deben coincidir con los que usa el servidor al registrar la marcación.
        const SHIFTS = [
            { name: 'Turno mañana', start: 6,  end: 14, icon: 'bi-sunrise-fill' },
            { name: 'Turno tarde',  start: 14, end: 22, icon: 'bi-sun-fill' },
            { name: 'Turno noche',  start: 22, end: 30, icon: 'bi-moon-stars-fill' } // 22:00 a 06:00 del día siguiente
        ];

        function pad(n) { return String(n).padStart(2, '0'); }

        function currentShift(now) {
            const h = now.getHours() + now.getMinutes() / 60 + now.getSeconds() / 3600;
            const t = h < 6 ? h + 24 : h; // la madrugada pertenece al turno noche
            return SHIFTS.find(s => t >= s.start && t < s.end) || SHIFTS[0];
        }

        // 1. RELOJ Y TURNO
        function tick() {
            const now = new Date();
            const h12 = now.getHours() % 12 || 12;
            document.getElementById('clock-hm').textContent = pad(h12) + ':' + pad(now.getMinutes());
            document.getElementById('clock-secs').textContent = pad(now.getSeconds());
            document.getElementById('clock-ampm').textContent = now.getHours() < 12 ? 'a. m.' : 'p. m.';
            const dateText = now.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            document.getElementById('clock-date').textContent = dateText.charAt(0).toUpperCase() + dateText.slice(1);

            const shift = currentShift(now);
            const h = now.getHours() + now.getMinutes() / 60 + now.getSeconds() / 3600;
            const t = h < 6 ? h + 24 : h;
            document.getElementById('shift-name').textContent = shift.name;
            document.getElementById('shift-range').textContent =
                pad(shift.start % 24) + ':00 a ' + pad(shift.end % 24) + ':00';
            document.getElementById('shift-bar').style.width =
                Math.min(100, Math.max(0, ((t - shift.start) / (shift.end - shift.start)) * 100)) + '%';
            document.getElementById('shift-icon').className = 'bi ' + shift.icon;

            const left = Math.max(0, Math.round((shift.end - t) * 60));
            document.getElementById('shift-left').textContent =
                'Termina en ' + Math.floor(left / 60) + ' h ' + pad(left % 60) + ' min';
        }
        tick();
        setInterval(tick, 1000);

        // 2. TECLADO VIRTUAL
        let selectedInput = null;
        let useKeyboard = false;
        try { useKeyboard = localStorage.getItem('rsu_kiosk_keyboard') === 'true'; } catch (e) {}

        const Keyboard = window.SimpleKeyboard.default;
        const keyboard = new Keyboard({
            onChange: input => onChange(input),
            onKeyPress: button => onKeyPress(button),
            layout: {
                'default': [
                    '1 2 3 4 5 6 7 8 9 0 - = {bksp}',
                    'q w e r t y u i o p [ ]',
                    'a s d f g h j k l ; \' \\',
                    '{shift} z x c v b n m , . /',
                    '{space}'
                ],
                'shift': [
                    '! @ # $ % ^ & * ( ) _ + {bksp}',
                    'Q W E R T Y U I O P { }',
                    'A S D F G H J K L : " |',
                    '{shift} Z X C V B N M < > ?',
                    '{space}'
                ]
            },
            display: {
                '{bksp}': 'Borrar ⌫',
                '{shift}': 'Mayús ⇧',
                '{space}': 'Espacio'
            }
        });

        $('#toggleKeyboard').prop('checked', useKeyboard);
        toggleKeyboardUI();

        $('#toggleKeyboard').on('change', function () {
            useKeyboard = $(this).is(':checked');
            try { localStorage.setItem('rsu_kiosk_keyboard', useKeyboard); } catch (e) {}
            toggleKeyboardUI();
        });

        function toggleKeyboardUI() {
            $('#keyboard-container').css('display', useKeyboard ? 'block' : 'none');
            // Con teclado en pantalla se evita que la tablet abra el suyo; sin él se escribe directo.
            $('.kiosk-input').prop('readonly', useKeyboard);
            if (!useKeyboard) { $('#dni').trigger('focus'); }
        }

        document.querySelectorAll('.kiosk-input').forEach(input => {
            input.addEventListener('focus', onInputFocus);
        });

        function onInputFocus(event) {
            selectedInput = event.target.id;
            keyboard.setOptions({ inputName: event.target.id });
        }

        function onChange(input) {
            if (!selectedInput) return;
            const el = document.getElementById(selectedInput);
            el.value = selectedInput === 'dni' ? input.replace(/\D/g, '').slice(0, 8) : input;
            if (selectedInput === 'dni') {
                keyboard.setInput(el.value, 'dni');
                updateCounter();
            }
            clearErrors();
        }

        function onKeyPress(button) {
            if (button === '{shift}') {
                keyboard.setOptions({ layoutName: keyboard.options.layoutName === 'default' ? 'shift' : 'default' });
            }
        }

        // DNI: solo dígitos al escribir con teclado físico
        $('#dni').on('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 8);
            keyboard.setInput(this.value, 'dni');
            updateCounter();
            clearErrors();
        });
        $('#password').on('input', clearErrors);

        function updateCounter() {
            const n = $('#dni').val().length;
            $('#dni-counter').text(n + ' de 8 dígitos').toggleClass('ok', n === 8);
            $('#dni-progress').toggleClass('ok', n === 8).find('span').css('width', (n / 8 * 100) + '%');
        }

        function clearErrors() {
            $('.kiosk-input').removeClass('invalid');
            $('.field-error').removeClass('show');
        }

        function fieldError(id, message) {
            $('#' + id).addClass('invalid');
            $('#' + id + '-error').addClass('show').find('b').text(message);
        }

        $('#togglePass').on('click', function () {
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $(this).find('i').attr('class', 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye'));
        });

        // Tono de confirmación sin archivos de audio
        function playSuccessSound() {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                const ctx = new AudioContext();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1200, ctx.currentTime + 0.1);
                gain.gain.setValueAtTime(0, ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0.3, ctx.currentTime + 0.05);
                gain.gain.linearRampToValueAtTime(0, ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) { /* sin audio */ }
        }

        function resetForm() {
            $('#kiosk-form')[0].reset();
            keyboard.clearInput('dni');
            keyboard.clearInput('password');
            selectedInput = null;
            updateCounter();
            clearErrors();
            $('#password').attr('type', 'password');
            $('#togglePass i').attr('class', 'bi bi-eye');
        }

        // 3. ENVÍO
        $('#kiosk-form').on('submit', function (e) {
            e.preventDefault();

            const btn = $('#btnSubmit');
            const dni = $('#dni').val().trim();
            const password = $('#password').val();

            clearErrors();
            let ok = true;
            if (!/^\d{8}$/.test(dni)) { fieldError('dni', 'El DNI debe tener 8 dígitos.'); ok = false; }
            if (!password) { fieldError('password', 'Ingrese su contraseña.'); ok = false; }
            if (!ok) return;

            btn.prop('disabled', true).find('span').text('Registrando...');

            $.ajax({
                url: "{{ route('admin.attendances.kiosk.process') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    dni: dni,
                    password: password
                },
                success: function (response) {
                    playSuccessSound();
                    resetForm();

                    const isIn = String(response.type || '').toLowerCase() === 'entrada';
                    $('#success-screen')
                        .removeClass('is-entrada is-salida')
                        .addClass(isIn ? 'is-entrada' : 'is-salida');
                    $('#success-photo').attr('src', response.photo);
                    $('#success-name').text(response.employee_name);
                    $('#success-type').text(isIn ? 'Entrada registrada' : 'Salida registrada');
                    $('#success-type-icon').attr('class', 'bi ' + (isIn ? 'bi-box-arrow-in-right' : 'bi-box-arrow-right'));
                    $('#success-badge-icon').attr('class', 'bi ' + (isIn ? 'bi-check-lg' : 'bi-hand-thumbs-up-fill'));
                    $('#success-greet').text(isIn ? '¡Bienvenido(a)!' : '¡Hasta pronto, gracias por su trabajo!');
                    $('#success-shift').text(currentShift(new Date()).name);
                    $('#success-time').text(response.time);

                    // Reinicia la animación de la barra de tiempo
                    const screen = document.getElementById('success-screen');
                    screen.classList.remove('show');
                    void screen.offsetWidth;
                    screen.classList.add('show');

                    setTimeout(() => screen.classList.remove('show'), 4000);
                },
                error: function (err) {
                    const json = err.responseJSON || {};
                    let msg = json.message || 'No se pudo registrar la marcación. Inténtelo de nuevo.';
                    if (json.errors) { msg = Object.values(json.errors).flat()[0] || msg; }

                    if (err.status === 401) {
                        $('#password').val('').trigger('focus');
                        keyboard.clearInput('password');
                    }
                    Swal.fire({ icon: err.status === 429 ? 'info' : 'error', title: 'No se registró', text: msg, timer: 3500, showConfirmButton: false });
                },
                complete: function () {
                    btn.prop('disabled', false).find('span').text('Marcar asistencia');
                }
            });
        });

        // Pantalla completa (útil cuando el kiosco queda fijo en una tablet)
        $('#btnFullscreen').on('click', function () {
            if (document.fullscreenElement) { document.exitFullscreen(); }
            else if (document.documentElement.requestFullscreen) { document.documentElement.requestFullscreen(); }
        });
        document.addEventListener('fullscreenchange', function () {
            $('#btnFullscreen i').attr('class', 'bi ' + (document.fullscreenElement ? 'bi-fullscreen-exit' : 'bi-arrows-fullscreen'));
        });

        // Al abrir, con teclado físico el cursor va directo al DNI
        if (!useKeyboard) { $('#dni').trigger('focus'); }
    </script>
</body>
</html>
