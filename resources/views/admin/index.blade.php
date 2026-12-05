@extends('adminlte::page')

@section('title', 'Sistema de Gestión de Residuos Sólidos')

@section('content')
    <div class="rsu-dash rsu-dash-full">
        <section class="rsu-panel rsu-panel-hero" aria-label="Bienvenida">
            <div class="rsu-hero" style="background-image:url('{{ $heroBg }}')">
                <div class="rsu-hero-inner">
                    <div class="rsu-hero-copy">
                        <p class="rsu-hero-date">{{ $today }}</p>
                        <h1 class="rsu-hero-title">
                            {{ $greeting }},<br>
                            <em>{{ $userName }}</em>
                        </h1>
                        <p class="rsu-hero-lead">
                            Panel de gestión para organizar la recolección de residuos sólidos, el personal, la flota y las zonas de servicio.
                        </p>
                        @if (rsu_can('scheduling.view'))
                            <a class="rsu-pill-btn rsu-pill-btn--lg" href="{{ route('admin.schedules.dashboard') }}">
                                <span>Ver programación diaria</span>
                                @include('admin.partials.pill-btn-arrow')
                            </a>
                        @endif
                    </div>

                    @if (isset($stats[0]))
                        <div class="rsu-glass">
                            <i class="bi {{ $stats[0]['icon'] }}" aria-hidden="true"></i>
                            <div>
                                <strong data-count="{{ $stats[0]['value'] }}">{{ $stats[0]['value'] }}</strong>
                                <span>{{ $stats[0]['title'] }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <div class="rsu-dash-body">
            @if (count($stats))
                <div class="rsu-divider" role="presentation">
                    <span>Resumen operativo</span>
                </div>

                <section class="rsu-panel rsu-panel-stats" aria-labelledby="rsu-stats-title">
                    <header class="rsu-panel-head">
                        <h2 id="rsu-stats-title">Indicadores del sistema</h2>
                        <p>Información disponible según los permisos de tu cuenta</p>
                    </header>
                    <div class="rsu-stats">
                        @foreach ($stats as $stat)
                            <a href="{{ $stat['href'] }}" class="rsu-stat tone-{{ $stat['tone'] }}" data-reveal>
                                <span class="ico"><i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                                <span class="meta">
                                    <strong data-count="{{ $stat['value'] }}">{{ $stat['value'] }}</strong>
                                    <b>{{ $stat['title'] }}</b>
                                    <small>{{ $stat['desc'] }}</small>
                                </span>
                                @include('admin.partials.pill-btn-arrow', ['arrowClass' => 'rsu-pill-btn__arrow rsu-pill-btn__arrow--stat'])
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="rsu-divider" role="presentation">
                <span>Módulos disponibles</span>
            </div>

            <section class="rsu-panel rsu-panel-quick" aria-labelledby="rsu-quick-title">
                <header class="rsu-panel-head">
                    <h2 id="rsu-quick-title">Acceso a las pantallas</h2>
                    <p>Abre directamente los módulos habilitados para tu usuario</p>
                </header>
                @if (count($quickLinks))
                    <nav class="rsu-quick" aria-label="Módulos disponibles">
                        @foreach ($quickLinks as $link)
                            <a href="{{ $link['href'] }}" class="rsu-pill-btn rsu-pill-btn--card tone-{{ $link['tone'] }}">
                                <span class="rsu-pill-btn__icon"><i class="bi {{ $link['icon'] }}" aria-hidden="true"></i></span>
                                <span class="rsu-pill-btn__copy">
                                    <strong>{{ $link['title'] }}</strong>
                                    <small>{{ $link['desc'] }}</small>
                                </span>
                                @include('admin.partials.pill-btn-arrow')
                            </a>
                        @endforeach
                    </nav>
                @else
                    <div class="rsu-empty">
                        No hay módulos asignados a tu cuenta todavía. Solicita al administrador que configure tus permisos.
                    </div>
                @endif
            </section>
        </div>
    </div>
@stop

@section('css')
    <link rel="preconnect" href="https://api.fontshare.com" crossorigin>
    <link href="https://api.fontshare.com/v2/css?f[]=zodiak@400,500,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v=10">
@stop

@section('js')
    <script src="{{ asset('js/admin-dashboard.js') }}?v=9"></script>
@stop
