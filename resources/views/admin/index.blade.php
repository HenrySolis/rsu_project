@extends('adminlte::page')

@section('title', 'Proyecto RSU')

@section('content')
    @php
        $now = now()->timezone('America/Lima');
        $hour = $now->hour;
        $greeting = match (true) {
            $hour < 5 => 'Buenas noches',
            $hour < 12 => 'Buenos días',
            $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };
        $today = ucfirst($now->locale('es')->isoFormat('dddd D [de] MMMM'));
        $name = trim(strtok(auth()->user()->name ?? 'equipo', ' '));
    @endphp

    <main class="welcome">
        <section class="welcome-hero">
            <div class="welcome-copy">
                <p class="welcome-date">{{ $today }}</p>
                <h1>{{ $greeting }},<br>{{ $name }}</h1>
                <p class="welcome-lead">
                    Bienvenido al catálogo del Proyecto RSU. Aquí administras las marcas, los modelos y los vehículos en un solo lugar.
                </p>
                <a class="welcome-cta" href="{{ url('admin/vehicles') }}">
                    Ver vehículos
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="welcome-art" aria-hidden="true">
                <svg viewBox="0 0 480 200" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path class="draw" pathLength="1" d="M28 142V122Q28 110 42 107L112 94L152 60Q158 54 168 54H298Q310 54 318 62L352 94L430 106Q452 110 452 126V142H420"/>
                    <path class="draw" pathLength="1" d="M28 142H68M172 142H290M394 142H420"/>
                    <path class="draw" pathLength="1" d="M136 94L166 66H228V94ZM240 66H296L324 94H240Z"/>
                    <circle class="draw" pathLength="1" cx="120" cy="142" r="26"/>
                    <circle class="draw" pathLength="1" cx="342" cy="142" r="26"/>
                    <circle class="pop" cx="120" cy="142" r="8"/>
                    <circle class="pop" cx="342" cy="142" r="8"/>
                    <path class="road" d="M0 182H480"/>
                </svg>
            </div>
        </section>

        <nav class="welcome-grid" aria-label="Secciones del catálogo">
            <a href="{{ url('admin/brands') }}">
                <span class="ico"><i class="fas fa-tags" aria-hidden="true"></i></span>
                <span class="txt"><strong>Marcas</strong><small>Fabricantes y su imagen</small></span>
                <i class="fas fa-chevron-right go" aria-hidden="true"></i>
            </a>
            <a href="{{ url('admin/brandmodels') }}">
                <span class="ico"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
                <span class="txt"><strong>Modelos</strong><small>La línea de cada marca</small></span>
                <i class="fas fa-chevron-right go" aria-hidden="true"></i>
            </a>
            <a href="{{ url('admin/vehicletypes') }}">
                <span class="ico"><i class="fas fa-car-side" aria-hidden="true"></i></span>
                <span class="txt"><strong>Tipos</strong><small>Sedán, pickup, SUV y más</small></span>
                <i class="fas fa-chevron-right go" aria-hidden="true"></i>
            </a>
            <a href="{{ url('admin/vehicles') }}">
                <span class="ico"><i class="fas fa-car" aria-hidden="true"></i></span>
                <span class="txt"><strong>Vehículos</strong><small>Ficha, color y fotos</small></span>
                <i class="fas fa-chevron-right go" aria-hidden="true"></i>
            </a>
        </nav>
    </main>
@stop

@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .welcome {
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --surface: #ffffff;
            --hover: #f1f5f9;
            --accent: #2456e6;
            --accent-ink: #ffffff;
            --accent-soft: color-mix(in srgb, var(--accent) 10%, transparent);
            max-width: 1080px;
            margin: 0 auto;
            padding: clamp(8px, 4vh, 40px) 0;
            color: var(--ink);
            font-family: 'Manrope', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        [data-bs-theme="dark"] .welcome,
        .dark-mode .welcome {
            --ink: #e8edf6;
            --muted: #94a3b8;
            --line: #223050;
            --surface: #111a2e;
            --hover: #17223a;
            --accent: #7ba0ff;
            --accent-ink: #0b1120;
        }

        .welcome a { text-decoration: none; }
        .welcome a:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }

        /* Hero */
        .welcome-hero {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: clamp(24px, 5vw, 64px);
            align-items: center;
            padding-bottom: clamp(32px, 6vh, 56px);
        }

        .welcome-date {
            margin: 0 0 14px;
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .welcome h1 {
            margin: 0;
            font-size: clamp(38px, 6vw, 64px);
            font-weight: 800;
            letter-spacing: -.04em;
            line-height: 1.02;
        }

        .welcome-lead {
            max-width: 46ch;
            margin: 20px 0 28px;
            color: var(--muted);
            font-size: 17px;
            line-height: 1.6;
        }

        .welcome-cta {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 22px;
            border-radius: 999px;
            background: var(--accent);
            color: var(--accent-ink);
            font-size: 15px;
            font-weight: 700;
            transition: transform .2s, box-shadow .2s;
        }

        .welcome-cta i { font-size: 11px; transition: transform .2s; }
        .welcome-cta:hover { color: var(--accent-ink); transform: translateY(-1px); box-shadow: 0 10px 24px -10px var(--accent); }
        .welcome-cta:hover i { transform: translateX(3px); }

        /* Ilustración (única animación, al cargar) */
        .welcome-art { color: var(--accent); }
        .welcome-art svg { display: block; width: 100%; height: auto; }

        .welcome-art .draw {
            stroke-dasharray: 1;
            stroke-dashoffset: 1;
            animation: draw 1.6s cubic-bezier(.6, .1, .2, 1) .15s forwards;
        }

        .welcome-art .pop {
            fill: currentColor;
            stroke: none;
            opacity: 0;
            animation: fade .5s ease 1.4s forwards;
        }

        .welcome-art .road { stroke: var(--line); stroke-width: 2; }

        @keyframes draw { to { stroke-dashoffset: 0; } }
        @keyframes fade { to { opacity: 1; } }

        /* Accesos */
        .welcome-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 14px;
        }

        .welcome-grid a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface);
            color: inherit;
            transition: border-color .2s, background .2s;
        }

        .welcome-grid a:hover { border-color: var(--accent); background: var(--hover); color: inherit; }

        .welcome-grid .ico {
            display: grid;
            place-items: center;
            flex: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 17px;
        }

        .welcome-grid .txt { display: flex; flex: 1; flex-direction: column; gap: 2px; min-width: 0; }
        .welcome-grid strong { font-size: 15px; font-weight: 700; }
        .welcome-grid small { color: var(--muted); font-size: 13px; }
        .welcome-grid .go { color: var(--muted); font-size: 11px; transition: transform .2s, color .2s; }
        .welcome-grid a:hover .go { color: var(--accent); transform: translateX(3px); }

        @media (max-width: 820px) {
            .welcome-hero { grid-template-columns: 1fr; }
            .welcome-art { order: -1; max-width: 340px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .welcome-art .draw { animation: none; stroke-dashoffset: 0; }
            .welcome-art .pop { animation: none; opacity: 1; }
            .welcome * { transition: none !important; }
        }
    </style>
@stop