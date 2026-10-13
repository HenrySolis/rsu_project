@extends('adminlte::page')



@section('title', 'Proyecto RSU')



@section('content')

    <div class="rsu-dash rsu-dash-full">

        <section class="rsu-panel rsu-panel-hero" aria-label="Bienvenida">

            <div class="rsu-hero" style="background-image:url('{{ $heroBg }}')">

                <div class="rsu-hero-inner">

                    <div class="rsu-hero-copy">

                        <p class="rsu-hero-date">{{ $today }}</p>

                        <h1 class="rsu-hero-title" aria-label="{{ $greeting }}, {{ $userName }}">
                            @foreach ($greetingTyping as $line)
                                @if ($line['order'] > 0)
                                    <br>
                                @endif
                                @if (! empty($line['emphasis']))
                                    <em>
                                @endif
                                <span
                                    class="rsu-typing"
                                    data-typing-text="{{ $line['text'] }}"
                                    data-typing-order="{{ $line['order'] }}"
                                >{{ $line['text'] }}</span>
                                @if (! empty($line['emphasis']))
                                    </em>
                                @endif
                            @endforeach
                        </h1>

                        <p class="rsu-hero-lead">

                            Bienvenido al catálogo del Proyecto RSU. Aquí administras las marcas, modelos y vehículos de forma simple y organizada.

                        </p>

                        <a class="rsu-pill-btn rsu-pill-btn--lg" href="{{ url('admin/vehicles') }}">
                            <span>Ver vehículos</span>
                            @include('admin.partials.pill-btn-arrow')
                        </a>

                    </div>



                    <div class="rsu-glass">

                        <i class="bi bi-bar-chart-fill" aria-hidden="true"></i>

                        <div>

                            <strong>+<span data-count="{{ $vehicleTotal }}">{{ $vehicleTotal }}</span></strong>

                            <span>Vehículos registrados</span>

                        </div>

                    </div>

                </div>

            </div>

        </section>



        <div class="rsu-dash-body">

            <div class="rsu-divider" role="presentation">

                <span>01 · Resumen del catálogo</span>

            </div>



            <section class="rsu-panel rsu-panel-stats" aria-labelledby="rsu-stats-title">

                <header class="rsu-panel-head">

                    <h2 id="rsu-stats-title">Indicadores</h2>

                    <p>Totales actuales en el sistema</p>

                </header>

                <div class="rsu-stats">

                    @foreach ($stats as $stat)

                        <a href="{{ $stat['href'] }}" class="rsu-stat tone-{{ $stat['tone'] }}" data-reveal>

                            <span class="ico"><i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i></span>

                            <span class="meta">

                                <strong data-count="{{ $stat['value'] }}">0</strong>

                                <b>{{ $stat['title'] }}</b>

                                <small>{{ $stat['desc'] }}</small>

                            </span>

                            @include('admin.partials.pill-btn-arrow', ['arrowClass' => 'rsu-pill-btn__arrow rsu-pill-btn__arrow--stat'])

                        </a>

                    @endforeach

                </div>

            </section>



            <div class="rsu-divider" role="presentation">

                <span>02 · Acceso rápido</span>

            </div>



            <section class="rsu-panel rsu-panel-quick" aria-labelledby="rsu-quick-title">

                <header class="rsu-panel-head">

                    <h2 id="rsu-quick-title">Acceso rápido</h2>

                    <p>Gestiona la información del catálogo desde aquí</p>

                </header>

                <nav class="rsu-quick" aria-label="Acceso rápido">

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

            </section>



            {{-- <div class="rsu-divider" role="presentation">

                <span>03 · Vehículos recientes</span>

            </div>



            <section class="rsu-panel rsu-panel-gallery" aria-labelledby="rsu-gallery-title">

                <header class="rsu-panel-head rsu-panel-head-row">

                    <div>

                        <h2 id="rsu-gallery-title">Galería reciente</h2>

                        <p>Últimos vehículos registrados en el sistema</p>

                    </div>

                    <a class="rsu-pill-btn rsu-pill-btn--sm" href="{{ url('admin/vehicles') }}">
                        <span>Ver todos</span>
                        @include('admin.partials.pill-btn-arrow')
                    </a>

                </header>

                <div class="rsu-carousel-wrap" data-carousel>

                    <button type="button" class="rsu-carousel-btn prev" aria-label="Anterior"><i class="bi bi-chevron-left"></i></button>

                    <div class="rsu-carousel">

                        @foreach ($showcaseVehicles as $vehicle)

                            <a href="{{ $vehicle['url'] }}" class="rsu-vcard">

                                <div class="rsu-vcard-photo">

                                    <img src="{{ $vehicle['photo'] }}" alt="{{ $vehicle['name'] }}" loading="lazy">

                                    <span class="rsu-vcard-badge">{{ $vehicle['type'] }}</span>

                                </div>

                                <div class="rsu-vcard-body">

                                    <strong>{{ $vehicle['brand'] }} {{ $vehicle['model'] }}</strong>

                                    <small>Galería del catálogo RSU</small>

                                    <div class="rsu-vcard-meta">

                                        <span><i style="background: {{ $vehicle['color_hex'] }}"></i>{{ $vehicle['color'] }}</span>

                                        <span>{{ $vehicle['year'] }}</span>

                                    </div>

                                </div>

                            </a>

                        @endforeach

                    </div>

                    <button type="button" class="rsu-carousel-btn next" aria-label="Siguiente"><i class="bi bi-chevron-right"></i></button>

                </div>

            </section> --}}

        </div>

    </div>

@stop



@section('css')

    <link rel="preconnect" href="https://api.fontshare.com" crossorigin>

    <link href="https://api.fontshare.com/v2/css?f[]=zodiak@400,500,700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v=9">

@stop



@section('js')

    <script src="{{ asset('js/admin-dashboard.js') }}?v=8"></script>

@stop

