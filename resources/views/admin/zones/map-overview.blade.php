@extends('adminlte::page')

@section('title', 'Proyecto RSU - Mapa de Zonas')

@section('content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="mb-0">Mapa de Zonas</h4>
        <a href="{{ route('admin.zones.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver al listado</a>
    </div>
    <div id="allZonesMap" class="overview-map" aria-label="Mapa de zonas registradas" data-zones="{{ json_encode($zones) }}"></div>
    <div class="card mt-3">
        <div class="card-body">
            <div id="zoneMapLegend" class="d-flex flex-wrap gap-3 text-muted small"></div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .overview-map {
            width: 100%;
            height: min(72vh, 820px);
            min-height: 420px;
            border: 1px solid #cbd5e1;
            background: #e8edf0;
        }
    </style>
@stop

@section('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function() {
            var element = document.getElementById('allZonesMap');
            var zones = [];
            try {
                zones = JSON.parse(element.dataset.zones || '[]');
            } catch (error) {
                zones = [];
            }

            if (!window.L) {
                element.textContent = 'No se pudo cargar el mapa. Verifique su conexión e inténtelo de nuevo.';
                return;
            }

            var map = L.map(element).setView([-6.77, -79.84], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            var bounds = [];
            var legend = [];
            zones.forEach(function(zone) {
                var points = (zone.coordinates || []).map(function(point) { return [point.latitude, point.longitude]; });
                if (points.length < 3) return;
                var active = zone.status === 'Activo';
                var color = active ? '#16805d' : '#64748b';
                var polygon = L.polygon(points, {
                    color: color,
                    weight: 3,
                    fillColor: active ? '#34a879' : '#94a3b8',
                    fillOpacity: active ? 0.24 : 0.12,
                    dashArray: active ? null : '6 5'
                }).addTo(map);
                polygon.bindPopup('<strong>' + $('<div>').text(zone.name).html() + '</strong><br>' +
                    $('<div>').text(zone.district + ', ' + zone.province + ', ' + zone.department).html() + '<br>' +
                    $('<div>').text(zone.status + ' · ' + zone.average_waste + ' kg/día').html());
                polygon.bindTooltip(zone.name);
                bounds.push(polygon.getBounds());
                legend.push('<span><i class="bi bi-square-fill" style="color:' + color + '"></i> ' + $('<div>').text(zone.name).html() + '</span>');
            });

            if (bounds.length) map.fitBounds(L.latLngBounds(bounds), { padding: [24, 24], maxZoom: 15 });
            document.getElementById('zoneMapLegend').innerHTML = legend.length ? legend.join('') : 'Aún no hay zonas con perímetros registrados.';
        })();
    </script>
@stop