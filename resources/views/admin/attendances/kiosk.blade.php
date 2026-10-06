<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kiosco de Marcación - RSU</title>
    <!-- Bootstrap CSS y Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- SimpleKeyboard CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simple-keyboard@latest/build/css/index.css">
    
    <style>
        body {
            background-color: #f4f6f9;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            user-select: none;
        }
        .kiosk-header {
            position: relative; /* Clave para centrar el reloj de forma absoluta */
            background-color: #0c4a6e;
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .clock-display {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            text-align: center;
        }
        .time { font-size: 3rem; font-weight: 700; line-height: 1; }
        .date { font-size: 1.2rem; opacity: 0.9; text-transform: capitalize; }
        
        /* Contenedor Principal */
        .main-container {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Pantalla de Formulario */
        .card-kiosk {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            padding: 3rem;
            width: 100%;
            max-width: 500px;
            transition: all 0.3s ease;
        }
        .form-control-lg {
            border-radius: 0.75rem;
            padding: 1rem;
            font-size: 1.25rem;
            text-align: center;
            letter-spacing: 2px;
        }
        
        /* Teclado Virtual */
        #keyboard-container {
            display: none; 
            width: 100%;
            max-width: 1200px; /* Ensanchado para aprovechar la pantalla */
            margin: 20px auto 0 auto;
        }
        .hg-theme-default {
            border-radius: 10px;
            background-color: #e2e8f0;
            padding: 10px;
        }

        /* Pantalla de Éxito (Oculta) */
        #success-screen {
            display: none;
            text-align: center;
            animation: fadeIn 0.5s;
        }
        .success-photo {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .mark-type { font-size: 2.5rem; font-weight: bold; text-transform: uppercase; }
        .mark-entrada { color: #16a34a; }
        .mark-salida { color: #ea580c; }
        
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }

        /* Tuerquita de ajustes */
        .settings-btn {
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.7);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.2s;
        }
        .settings-btn:hover { color: white; }
    </style>
</head>
<body>

    <!-- Cabecera y Reloj -->
    <header class="kiosk-header">
        <div>
            <h2 class="m-0 fw-bold"><i class="bi bi-trash3-fill"></i> Sistema RSU</h2>
            <small>Municipalidad Distrital</small>
        </div>
        <div class="clock-display">
            <div class="time" id="clock-time">00:00:00</div>
            <div class="date" id="clock-date">Cargando fecha...</div>
        </div>
        <div>
            <button class="settings-btn" data-bs-toggle="modal" data-bs-target="#settingsModal">
                <i class="bi bi-gear-fill"></i>
            </button>
        </div>
    </header>

    <div class="main-container flex-column">
        
        <!-- PANTALLA 1: Formulario -->
        <div id="form-screen" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
            <div class="card-kiosk">
                <h3 class="text-center mb-4 fw-bold text-secondary">Registro de Asistencia</h3>
                <form id="kiosk-form">
                    <div class="mb-4">
                        <input type="text" class="form-control form-control-lg kiosk-input" id="dni" placeholder="INGRESE SU DNI" autocomplete="off" readonly>
                    </div>
                    <div class="mb-4">
                        <input type="password" class="form-control form-control-lg kiosk-input" id="password" placeholder="CONTRASEÑA" autocomplete="new-password" readonly>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold" id="btnSubmit" style="padding: 1rem; font-size: 1.2rem; border-radius: 0.75rem;">
                        MARCAR ASISTENCIA
                    </button>
                </form>
            </div>

            <!-- Contenedor del Teclado Virtual -->
            <div id="keyboard-container">
                <div class="simple-keyboard"></div>
            </div>
        </div>

        <!-- PANTALLA 2: Éxito -->
        <div id="success-screen">
            <img src="" id="success-photo" class="success-photo" alt="Foto Empleado">
            <h2 id="success-name" class="display-6 fw-bold">Nombre del Empleado</h2>
            <div id="success-type" class="mark-type my-3">ENTRADA REGISTRADA</div>
            <p class="fs-4 text-muted">Hora: <strong id="success-time">00:00</strong></p>
        </div>

    </div>

    <!-- Modal de Ajustes -->
    <div class="modal fade" id="settingsModal" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Ajustes del Kiosco</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="toggleKeyboard" style="width: 40px; height: 20px;">
                        <label class="form-check-label ms-2 mt-1 fw-bold" for="toggleKeyboard">Teclado en pantalla</label>
                    </div>
                    <small class="text-muted d-block mt-2">Ideal para pantallas táctiles. La preferencia se guarda en este navegador.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-keyboard@latest/build/index.js"></script>

    <script>
        // 1. RELOJ EN TIEMPO REAL
        setInterval(() => {
            const now = new Date();
            document.getElementById('clock-time').innerText = now.toLocaleTimeString('es-PE', { hour12: true });
            document.getElementById('clock-date').innerText = now.toLocaleDateString('es-PE', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        }, 1000);

        // 2. CONFIGURACIÓN DEL TECLADO VIRTUAL
        let selectedInput = null;
        let useKeyboard = localStorage.getItem('rsu_kiosk_keyboard') === 'true';
        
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
                '{shift}': 'Símbolos/Mayús ⇧',
                '{space}': 'Espacio'
            }
        });

        // Aplicar preferencia al cargar
        $('#toggleKeyboard').prop('checked', useKeyboard);
        toggleKeyboardUI();

        // Evento del Switch en modal
        $('#toggleKeyboard').on('change', function() {
            useKeyboard = $(this).is(':checked');
            localStorage.setItem('rsu_kiosk_keyboard', useKeyboard);
            toggleKeyboardUI();
        });

        function toggleKeyboardUI() {
            if (useKeyboard) {
                $('#keyboard-container').show();
                $('.kiosk-input').prop('readonly', true); // Evita que el celular/tablet abra su propio teclado
            } else {
                $('#keyboard-container').hide();
                $('.kiosk-input').prop('readonly', false);
            }
        }

        // Conectar inputs al teclado virtual
        document.querySelectorAll('.kiosk-input').forEach(input => {
            input.addEventListener('focus', onInputFocus);
        });

        function onInputFocus(event) {
            selectedInput = event.target.id;
            keyboard.setOptions({ inputName: event.target.id });
        }

        function onChange(input) {
            if (selectedInput) {
                document.getElementById(selectedInput).value = input;
            }
        }

        function onKeyPress(button) {
            if (button === "{shift}") {
                let currentLayout = keyboard.options.layoutName;
                let shiftToggle = currentLayout === "default" ? "shift" : "default";
                keyboard.setOptions({ layoutName: shiftToggle });
            }
        }

        // Generador de sonido de confirmación nativo (Web Audio API) sin requerir archivos mp3
        function playSuccessSound() {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                const ctx = new AudioContext();
                const osc = ctx.createOscillator();
                const gainNode = ctx.createGain();

                osc.type = 'sine';
                osc.frequency.setValueAtTime(800, ctx.currentTime); // Tono inicial
                osc.frequency.exponentialRampToValueAtTime(1200, ctx.currentTime + 0.1); // Sube el tono rápido (estilo "ding")

                gainNode.gain.setValueAtTime(0, ctx.currentTime);
                gainNode.gain.linearRampToValueAtTime(0.3, ctx.currentTime + 0.05);
                gainNode.gain.linearRampToValueAtTime(0, ctx.currentTime + 0.3); // Se desvanece suavemente

                osc.connect(gainNode);
                gainNode.connect(ctx.destination);

                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) {
                console.log("Audio no soportado en este navegador");
            }
        }

        // 3. ENVÍO DEL FORMULARIO AJAX
        $('#kiosk-form').on('submit', function(e) {
            e.preventDefault();
            
            let btn = $('#btnSubmit');
            let dni = $('#dni').val();
            let password = $('#password').val();

            if (!dni || !password) {
                Swal.fire({ icon: 'warning', title: 'Faltan datos', text: 'Ingrese DNI y contraseña', timer: 2000, showConfirmButton: false });
                return;
            }

            btn.prop('disabled', true).text('PROCESANDO...');

            $.ajax({
                url: "{{ route('admin.attendances.kiosk.process') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    dni: dni,
                    password: password
                },
                success: function(response) {
                    playSuccessSound();
                    // Limpiar formulario y teclado
                    $('#kiosk-form')[0].reset();
                    keyboard.clearInput('dni');
                    keyboard.clearInput('password');
                    selectedInput = null;

                    // Ocultar formulario, mostrar éxito
                    $('#form-screen').hide();
                    $('#success-screen').show();

                    // Llenar datos de éxito
                    $('#success-photo').attr('src', response.photo);
                    $('#success-name').text(response.employee_name);
                    $('#success-time').text(response.time);
                    
                    let typeEl = $('#success-type');
                    if (response.type === 'Entrada') {
                        typeEl.text('ENTRADA REGISTRADA').removeClass('mark-salida').addClass('mark-entrada');
                    } else {
                        typeEl.text('SALIDA REGISTRADA').removeClass('mark-entrada').addClass('mark-salida');
                    }

                    // Resetear auto-limpieza a los 4 segundos
                    setTimeout(() => {
                        $('#success-screen').hide();
                        $('#form-screen').show();
                    }, 4000);
                },
                error: function(err) {
                    let msg = err.responseJSON && err.responseJSON.message ? err.responseJSON.message : 'Ocurrió un error';
                    Swal.fire({ icon: 'error', title: 'Error', text: msg, timer: 3000, showConfirmButton: false });
                },
                complete: function() {
                    btn.prop('disabled', false).text('MARCAR ASISTENCIA');
                }
            });
        });
    </script>
</body>
</html>