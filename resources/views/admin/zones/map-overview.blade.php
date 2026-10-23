@extends('adminlte::page')

@section('title', 'Proyecto RSU - Explorador de Zonas')

@php
    $explorerConfig = [
        'zones' => $zones,
        'districtBoundaries' => $districtBoundaries,
        'defaultMapView' => $defaultMapView,
        'defaultDepartmentId' => $defaultDepartmentId,
        'defaultProvinceId' => $defaultProvinceId,
        'defaultDistrictId' => $defaultDistrictId,
        'routes' => [
            'provinces' => url('admin/ubigeo/departments/__ID__/provinces'),
            'districts' => url('admin/ubigeo/provinces/__ID__/districts'),
        ],
    ];
@endphp

@section('content')
    <div id="zonesMapExplorer" class="zones-map-explorer" data-config='@json($explorerConfig)'>
        <div class="zones-explorer-shell">
            <header class="zones-explorer-header">
                <h1 class="zones-explorer-title">
                    <i class="bi bi-globe-americas"></i> EXPLORADOR DE ZONAS GEOGRÁFICAS
                </h1>
                <a href="{{ route('admin.zones.index') }}" class="btn btn-sm btn-light zones-explorer-close-top" aria-label="Cerrar explorador">
                    <i class="bi bi-x-lg"></i>
                </a>
            </header>

            <div class="zones-explorer-body">
                <aside class="zones-explorer-sidebar">
                    <section class="zones-explorer-panel">
                        <h2 class="zones-explorer-panel-title">Filtros de Búsqueda</h2>
                        <div class="mb-3">
                            <label class="form-label zones-explorer-label" for="explorerDepartment">Departamento</label>
                            <select id="explorerDepartment" class="form-select zones-explorer-select">
                                <option value="">Seleccione departamento...</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected($defaultDepartmentId === $department->id)>
                                        {{ \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($department->name)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label zones-explorer-label" for="explorerProvince">Provincia</label>
                            <select id="explorerProvince" class="form-select zones-explorer-select" disabled>
                                <option value="">Seleccione provincia...</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label zones-explorer-label" for="explorerDistrict">Distrito</label>
                            <select id="explorerDistrict" class="form-select zones-explorer-select" disabled>
                                <option value="">Seleccione distrito...</option>
                            </select>
                        </div>
                    </section>

                    <section class="zones-explorer-panel">
                        <h2 class="zones-explorer-panel-title">Estadísticas</h2>
                        <div class="zones-explorer-stats">
                            <div class="zones-stat-card">
                                <span class="zones-stat-label">ZONAS ENCONTRADAS</span>
                                <strong id="statZonesFound" class="zones-stat-value">0</strong>
                            </div>
                            <div class="zones-stat-card zones-stat-card-active">
                                <span class="zones-stat-label">ACTIVAS</span>
                                <strong id="statZonesActive" class="zones-stat-value">0</strong>
                            </div>
                            <div class="zones-stat-card">
                                <span class="zones-stat-label">TOTAL PUNTOS</span>
                                <strong id="statTotalPoints" class="zones-stat-value">0</strong>
                            </div>
                        </div>
                    </section>

                    <section class="zones-explorer-panel zones-explorer-legend-panel">
                        <h2 class="zones-explorer-panel-title">Leyenda del Mapa</h2>
                        <ul class="zones-explorer-legend list-unstyled mb-0">
                            <li><span class="legend-swatch legend-swatch-zone"></span> ZONAS ACTIVAS</li>
                            <li><span class="legend-swatch legend-swatch-district"></span> DISTRITO SELECCIONADO</li>
                        </ul>
                    </section>
                </aside>

                <div class="zones-explorer-map-wrap">
                    <div class="zones-explorer-map-toolbar">
                        <div id="explorerLocationLabel" class="zones-explorer-location">
                            Jose Leonardo Ortiz, Chiclayo, Lambayeque
                        </div>
                        <div class="zones-explorer-map-actions">
                            <button type="button" class="btn btn-sm btn-light" id="btnExplorerFitZones" title="Enfocar zonas">
                                <i class="bi bi-bullseye"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light" id="btnExplorerFitDistrict" title="Enfocar distrito">
                                <i class="bi bi-arrows-fullscreen"></i>
                            </button>
                        </div>
                    </div>
                    <div id="explorerMap" class="zones-explorer-map" aria-label="Mapa explorador de zonas geográficas"></div>
                </div>
            </div>

            <footer class="zones-explorer-footer">
                <span id="explorerFooterCount" class="zones-explorer-footer-text">0 ZONAS ENCONTRADAS EN ESTA UBICACIÓN</span>
                <a href="{{ route('admin.zones.index') }}" class="btn btn-primary zones-explorer-close-btn">
                    <i class="bi bi-x-lg"></i> CERRAR
                </a>
            </footer>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .content-wrapper > .content {
            padding: 0.75rem;
        }

        .zones-map-explorer {
            --zones-navy: #073b67;
            --zones-navy-dark: #052948;
            --zones-border: #cbd5e1;
            --zones-muted: #64748b;
        }

        .zones-explorer-shell {
            border: 1px solid var(--zones-border);
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 53, 87, 0.08);
        }

        .zones-explorer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 18px;
            background: linear-gradient(90deg, var(--zones-navy-dark), var(--zones-navy));
            color: #fff;
        }

        .zones-explorer-title {
            margin: 0;
            font-size: clamp(1rem, 2vw, 1.15rem);
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .zones-explorer-close-top {
            color: var(--zones-navy);
            font-weight: 700;
        }

        .zones-explorer-body {
            display: grid;
            grid-template-columns: minmax(250px, 300px) minmax(0, 1fr);
            min-height: min(72vh, 760px);
        }

        .zones-explorer-sidebar {
            border-right: 1px solid var(--zones-border);
            background: #f8fafc;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .zones-explorer-panel {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
        }

        .zones-explorer-panel-title {
            margin: 0 0 10px;
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--zones-navy);
        }

        .zones-explorer-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--zones-muted);
            margin-bottom: 4px;
        }

        .zones-explorer-select {
            border-radius: 6px;
            font-size: 0.92rem;
        }

        .zones-explorer-select:focus,
        .zones-explorer-select.has-value {
            border-color: #f59e0b;
            box-shadow: 0 0 0 0.2rem rgba(245, 158, 11, 0.25);
        }

        .zones-explorer-stats {
            display: grid;
            gap: 8px;
        }

        .zones-stat-card {
            border: 1px solid #dbeafe;
            background: #f8fbff;
            border-radius: 8px;
            padding: 10px 12px;
        }

        .zones-stat-card-active {
            border-color: #86efac;
            background: #ecfdf3;
        }

        .zones-stat-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: var(--zones-muted);
            margin-bottom: 2px;
        }

        .zones-stat-value {
            font-size: 1.35rem;
            line-height: 1.1;
            color: var(--zones-navy);
        }

        .zones-stat-card-active .zones-stat-value {
            color: #15803d;
        }

        .zones-explorer-legend li {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }

        .legend-swatch {
            width: 14px;
            height: 14px;
            border-radius: 2px;
            display: inline-block;
        }

        .legend-swatch-zone {
            background: #22c55e;
        }

        .legend-swatch-district {
            background: #0f3557;
        }

        .zones-explorer-map-wrap {
            display: flex;
            flex-direction: column;
            min-height: 100%;
        }

        .zones-explorer-map-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--zones-border);
            background: #fff;
        }

        .zones-explorer-location {
            font-weight: 700;
            color: var(--zones-navy);
            font-size: 0.95rem;
        }

        .zones-explorer-map-actions .btn {
            border-color: #cbd5e1;
        }

        .zones-explorer-map {
            flex: 1;
            min-height: 420px;
            background: #e8edf0;
        }

        .zones-explorer-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            border-top: 1px solid var(--zones-border);
            background: #f8fafc;
        }

        .zones-explorer-footer-text {
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: var(--zones-navy);
        }

        .zones-explorer-close-btn {
            background: var(--zones-navy);
            border-color: var(--zones-navy);
            font-weight: 700;
            letter-spacing: 0.03em;
        }

        .zone-popup-title {
            margin: 0 0 8px;
            font-weight: 800;
            color: var(--zones-navy);
        }

        .zone-popup-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 6px;
        }

        .zone-popup-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.03em;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
        }

        .badge-inactive {
            background: #e2e8f0;
            color: #475569;
        }

        .badge-points {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .zone-popup-desc {
            margin: 0;
            font-size: 0.82rem;
            color: #475569;
        }

        .leaflet-container {
            font-family: inherit;
        }

        @media (max-width: 991px) {
            .zones-explorer-body {
                grid-template-columns: 1fr;
            }

            .zones-explorer-sidebar {
                border-right: 0;
                border-bottom: 1px solid var(--zones-border);
            }
        }
    </style>
@stop

@section('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/zones-map-explorer.js') }}?v={{ filemtime(public_path('js/zones-map-explorer.js')) }}"></script>
@stop
