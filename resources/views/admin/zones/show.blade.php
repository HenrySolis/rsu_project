@extends('adminlte::page')

@section('title', 'Proyecto RSU - ' . $zone->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $zone->name }}</h4>
            <div class="text-muted">{{ $zone->district }}, {{ $zone->province }}, {{ $zone->department }}</div>
        </div>
        <a href="{{ route('admin.zones.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver al listado</a>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-3"><strong>Estado:</strong> {{ $zone->status }}</div>
        <div class="col-md-3"><strong>Residuos:</strong> {{ number_format((float) $zone->average_waste, 2) }} kg/día</div>
        <div class="col-md-6"><strong>Descripción:</strong> {{ $zone->description ?: 'Sin descripción' }}</div>
    </div>
    <div id="singleZoneMap" class="single-zone-map" data-zone="{{ json_encode($zone) }}" data-reference-zones="{{ json_encode($referenceZones) }}"></div>
@stop

@section('css')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .single-zone-map {
            width: 100%;
            height: min(72vh, 820px);
            min-height: 420px;
            border: 1px solid #cbd5e1;
        }
    </style>
@stop

@section('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function() {
            var element = document.getElementById('singleZoneMap');
            if (!window.L) {
                element.textContent = 'No se pudo cargar el mapa. Verifique su conexión e inténtelo de nuevo.';
                return;
            }
            var zone = JSON.parse(element.dataset.zone || '{}');
            var references = JSON.parse(element.dataset.referenceZones || '[]');
            var map = L.map(element).setView([-6.77, -79.84], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            var bounds = [];
            references.forEach(function(reference) {
                var points = (reference.coordinates || []).map(function(point) { return [point.latitude, point.longitude]; });
                if (points.length < 3) return;
                var polygon = L.polygon(points, { color: '#64748b', weight: 2, dashArray: '5 5', fillOpacity: 0.05 }).addTo(map);
                polygon.bindTooltip(reference.name);
                bounds.push(polygon.getBounds());
            });
            var points = (zone.coordinates || []).map(function(point) { return [point.latitude, point.longitude]; });
            if (points.length >= 3) {
                var selected = L.polygon(points, { color: '#2563eb', weight: 3, fillColor: '#60a5fa', fillOpacity: 0.32 }).addTo(map);
                selected.bindPopup('<strong>' + $('<div>').text(zone.name).html() + '</strong>');
                bounds.push(selected.getBounds());
            }
            if (bounds.length) map.fitBounds(L.latLngBounds(bounds), { padding: [20, 20], maxZoom: 16 });
        })();
    </script>
@stop