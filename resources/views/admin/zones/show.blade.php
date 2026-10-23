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
    <script src="{{ asset('js/zones-map-layers.js') }}?v={{ filemtime(public_path('js/zones-map-layers.js')) }}"></script>
    <script>
        (function() {
            var element = document.getElementById('singleZoneMap');
            if (!window.L) {
                element.textContent = 'No se pudo cargar el mapa. Verifique su conexión e inténtelo de nuevo.';
                return;
            }
            function escapeHtml(value) {
                var node = document.createElement('div');
                node.textContent = value == null ? '' : String(value);
                return node.innerHTML;
            }
            var zone = JSON.parse(element.dataset.zone || '{}');
            var references = JSON.parse(element.dataset.referenceZones || '[]');
            var map = L.map(element).setView([-6.7535, -79.8435], 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            var bounds = window.RsuZoneMapLayers
                ? window.RsuZoneMapLayers.addUsedZoneLayers(map, references, escapeHtml)
                : [];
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