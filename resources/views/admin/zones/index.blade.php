@extends('adminlte::page')

@section('title', 'Proyecto RSU - Zonas')

@section('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css">
@stop

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50"><h4><i class="bi bi-geo-alt-fill"></i> Lista de Zonas</h4></div>
            <div class="w-50 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-success" id="btnMapaZonas"><i class="bi bi-map"></i> Ver Mapa de Zonas</button>
                <button type="button" class="btn btn-info text-white" id="btnNuevo"><i class="bi bi-plus-circle-fill"></i> Nueva Zona</button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Distrito</th>
                        <th>Provincia</th>
                        <th>Departamento</th>
                        <th>Descripción</th>
                        <th>Coordenadas</th>
                        <th>Estado</th>
                        <th>Residuos prom.</th>
                        <th>Fecha creación</th>
                        <th width="110">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Zona</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="mapModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mapModalLabel">Mapa de zonas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"><div id="viewMap" style="height: 520px; border-radius: 8px;"></div></div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
    <script>
        function escapeHtml(v) { return $('<div>').text(v ?? '').html(); }
        function mensajeError(err) {
            var r = err.responseJSON || {};
            if (r.errors) { return Object.values(r.errors).flat().join('\n'); }
            return r.message || 'Ocurrió un error inesperado.';
        }
        function showError(err) { Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' }); }

        var DEFAULT_CENTER = @json(config('rsu.zones.center')); // José Leonardo Ortiz
        var AREA_BOUNDS = L.latLngBounds(@json(config('rsu.zones.bounds')));
        var OSM = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        var CARTO = 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png';
        var OSM_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
        var CARTO_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>';

        function validCoordinates(coordinates) {
            if (!Array.isArray(coordinates)) { return []; }
            return coordinates.filter(function (point) {
                if (!Array.isArray(point) || point.length < 2) { return false; }
                var lat = parseFloat(point[0]), lng = parseFloat(point[1]);
                return Number.isFinite(lat) && Number.isFinite(lng)
                    && Math.abs(lat) <= 90 && Math.abs(lng) <= 180
                    && AREA_BOUNDS.contains([lat, lng]);
            }).map(function (point) { return [parseFloat(point[0]), parseFloat(point[1])]; });
        }

        function addBaseMap(map) {
            var fallbackAdded = false;
            var osmLayer = L.tileLayer(OSM, { attribution: OSM_ATTR, maxZoom: 19 });
            var cartoLayer = L.tileLayer(CARTO, { attribution: CARTO_ATTR, maxZoom: 20 });

            osmLayer.on('tileerror', function () {
                if (fallbackAdded || !map.getContainer().isConnected) { return; }
                fallbackAdded = true;
                console.warn('No se pudieron cargar las tiles de OpenStreetMap; usando fallback de CARTO.');
                if (map.hasLayer(osmLayer)) { map.removeLayer(osmLayer); }
                cartoLayer.addTo(map);
            });

            osmLayer.addTo(map);
            return osmLayer;
        }

        var table = $('#DataTable').DataTable({
            ajax: { url: "{{ route('admin.zones.index') }}", dataSrc: 'data' },
            processing: true,
            language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
            columns: [
                { data: 'name', render: function (d) { return '<strong>' + escapeHtml(d) + '</strong>'; } },
                { data: 'district', render: function (d) { return escapeHtml(d); } },
                { data: 'province', render: function (d) { return escapeHtml(d); } },
                { data: 'department', render: function (d) { return escapeHtml(d); } },
                { data: 'description', render: function (d) { return escapeHtml(d); } },
                { data: 'coordinates', render: function (d) { return '<span class="badge bg-info">' + d + ' puntos</span>'; } },
                { data: 'status', render: function (d) { return '<span class="badge bg-' + (d === 'Activo' ? 'success' : 'danger') + '">' + escapeHtml(d) + '</span>'; } },
                { data: 'average_waste' },
                { data: 'created_at' },
                {
                    data: 'id', orderable: false, searchable: false,
                    render: function (id) {
                        return '<button class="btn btn-sm btn-info text-white btnPerimetro" data-id="' + id + '" title="Ver perímetro"><i class="bi bi-map"></i></button> ' +
                            '<button class="btn btn-sm btn-warning btnEditar" data-id="' + id + '" title="Editar"><i class="bi bi-pencil-square"></i></button> ' +
                            '<button class="btn btn-sm btn-danger btnEliminar" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        // ---------- Mapa del formulario (trazado del perímetro) ----------
        var zoneMap = null, drawnItems = null, refLayer = null, searchMarker = null, points = [];

        function syncPoints() {
            $('#zoneCoordinates').val(JSON.stringify(points));
            var $l = $('#zonePointsList').empty();
            if (!points.length) { $l.html('<small class="text-muted">Aún no hay coordenadas.</small>'); return; }
            points.forEach(function (p, i) {
                $l.append('<span class="badge bg-light text-dark border me-1 mb-1">' + (i + 1) + '. ' + p[0].toFixed(6) + ', ' + p[1].toFixed(6) +
                    ' <a href="#" class="text-danger ms-1 btnDelPoint" data-i="' + i + '" title="Eliminar"><i class="bi bi-x-circle-fill"></i></a></span>');
            });
        }

        function redrawPolygon() {
            drawnItems.clearLayers();
            if (points.length >= 3) {
                L.polygon(points, { color: '#6f42c1', fillOpacity: 0.3 }).addTo(drawnItems);
            } else if (points.length) {
                L.polyline(points, { color: '#6f42c1', dashArray: '4' }).addTo(drawnItems);
                points.forEach(function (p) { L.circleMarker(p, { radius: 4, color: '#6f42c1' }).addTo(drawnItems); });
            }
            syncPoints();
        }

        function fitPoints() {
            if (zoneMap && points.length) { zoneMap.fitBounds(L.latLngBounds(points), { padding: [30, 30] }); }
        }

        function initZoneMap() {
            var $f = $('.zone-form');
            if (!$f.length) { return; }
            if (zoneMap) { zoneMap.remove(); zoneMap = null; }
            points = validCoordinates($f.data('coords'));
            var currentId = String($f.data('current-id') || '');

            zoneMap = L.map('zoneMap', { maxBounds: AREA_BOUNDS, minZoom: 10 });
            var map = zoneMap;
            map.setView(DEFAULT_CENTER, 14);
            addBaseMap(map);
            drawnItems = new L.FeatureGroup().addTo(map);
            refLayer = new L.FeatureGroup().addTo(map);

            map.addControl(new L.Control.Draw({
                draw: { polygon: { allowIntersection: false, showArea: true, shapeOptions: { color: '#6f42c1' } },
                        polyline: false, rectangle: false, circle: false, marker: false, circlemarker: false },
                edit: { featureGroup: drawnItems }
            }));

            map.on(L.Draw.Event.CREATED, function (e) {
                var pts = e.layer.getLatLngs()[0].map(function (ll) { return [ll.lat, ll.lng]; });
                if (!pts.every(function (p) { return AREA_BOUNDS.contains(p); })) {
                    Swal.fire('Fuera del área', 'El perímetro debe estar dentro de la provincia de Chiclayo.', 'warning'); return;
                }
                points = pts;
                redrawPolygon();
            });
            map.on(L.Draw.Event.EDITED, function () {
                drawnItems.eachLayer(function (layer) {
                    if (layer.getLatLngs) {
                        var ll = layer.getLatLngs(); ll = Array.isArray(ll[0]) ? ll[0] : ll;
                        points = ll.map(function (p) { return [p.lat, p.lng]; });
                    }
                });
                syncPoints();
            });
            map.on(L.Draw.Event.DELETED, function () {
                if (!drawnItems.getLayers().length) { points = []; syncPoints(); }
            });

            // Zonas existentes como referencia
            $.get("{{ route('admin.zones.map') }}").done(function (r) {
                if (zoneMap !== map || !refLayer) { return; }
                r.zones.forEach(function (z) {
                    var coordinates = validCoordinates(z.coordinates);
                    if (String(z.id) === currentId || coordinates.length < 3) { return; }
                    L.polygon(coordinates, { color: '#dc3545', weight: 2, fillOpacity: 0.15 }).bindTooltip(z.name).addTo(refLayer);
                });
            });

            redrawPolygon();
            fitPoints();
            setTimeout(function () {
                if (zoneMap === map && map.getContainer().isConnected) { map.invalidateSize(); }
            }, 200);
        }

        // Selects dependientes departamento > provincia > distrito
        function fillSelect($s, items, selected) {
            $s.empty();
            items.forEach(function (i) { $s.append($('<option>').val(i).text(i).prop('selected', i === selected)); });
        }
        function initUbigeo() {
            var $f = $('.zone-form'), data = $f.data('ubigeo');
            fillSelect($('#zone_province'), Object.keys(data[$('#zone_department').val()] || {}), $f.data('province'));
            fillSelect($('#zone_district'), (data[$('#zone_department').val()] || {})[$('#zone_province').val()] || [], $f.data('district'));
        }
        $(document).on('change', '#zone_department', function () { $('.zone-form').data('province', '').data('district', ''); initUbigeo(); });
        $(document).on('change', '#zone_province', function () { $('.zone-form').data('district', ''); initUbigeo(); });

        $(document).on('click', '#btnZoneAddPoint', function () {
            var lat = parseFloat($('#zoneLat').val()), lng = parseFloat($('#zoneLng').val());
            if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
                Swal.fire('Coordenada inválida', 'Ingrese una latitud y longitud válidas.', 'warning'); return;
            }
            if (!AREA_BOUNDS.contains([lat, lng])) {
                Swal.fire('Fuera del área', 'La coordenada debe estar dentro de la provincia de Chiclayo.', 'warning'); return;
            }
            points.push([lat, lng]);
            $('#zoneLat, #zoneLng').val('');
            redrawPolygon();
        });
        $(document).on('click', '#btnZoneClear', function () { points = []; redrawPolygon(); });
        $(document).on('click', '.btnDelPoint', function (e) { e.preventDefault(); points.splice($(this).data('i'), 1); redrawPolygon(); });
        $(document).on('click', '#btnZoneCenter', function () {
            if (!zoneMap) { return; }
            points.length ? fitPoints() : zoneMap.setView(DEFAULT_CENTER, 14);
        });

        function searchAddress() {
            var q = $('#zoneSearch').val().trim();
            if (!q) { return; }
            var district = $('#zone_district').val() || '';
            $.getJSON('https://nominatim.openstreetmap.org/search', { format: 'json', limit: 1, countrycodes: 'pe', bounded: 1, viewbox: [AREA_BOUNDS.getWest(), AREA_BOUNDS.getNorth(), AREA_BOUNDS.getEast(), AREA_BOUNDS.getSouth()].join(','), q: q + ', ' + district + ', Chiclayo' })
                .done(function (res) {
                    if (!res.length) { Swal.fire('Sin resultados', 'No se encontró esa dirección.', 'info'); return; }
                    if (!zoneMap) { return; }
                    var ll = [parseFloat(res[0].lat), parseFloat(res[0].lon)];
                    if (!ll.every(Number.isFinite) || !AREA_BOUNDS.contains(ll)) {
                        Swal.fire('Ubicación inválida', 'La dirección encontrada está fuera del área de trabajo.', 'warning'); return;
                    }
                    if (searchMarker) { zoneMap.removeLayer(searchMarker); }
                    searchMarker = L.marker(ll).addTo(zoneMap).bindPopup(escapeHtml(res[0].display_name)).openPopup();
                    zoneMap.setView(ll, 17);
                    $('#zoneLat').val(ll[0].toFixed(6)); $('#zoneLng').val(ll[1].toFixed(6));
                })
                .fail(function () { Swal.fire('Error', 'No se pudo consultar el buscador de direcciones.', 'error'); });
        }
        $(document).on('click', '#btnZoneSearch', searchAddress);
        $(document).on('keydown', '#zoneSearch', function (e) { if (e.key === 'Enter') { e.preventDefault(); searchAddress(); } });

        $('#formModal').on('shown.bs.modal', function () { initUbigeo(); initZoneMap(); });
        $('#formModal').on('hide.bs.modal', function () {
            if (this.contains(document.activeElement)) { document.activeElement.blur(); }
        });
        $('#formModal').on('hidden.bs.modal', function () {
            if (zoneMap) { zoneMap.remove(); zoneMap = null; }
            drawnItems = null;
            refLayer = null;
            searchMarker = null;
        });

        function openForm(url, title) {
            $.get(url).done(function (html) {
                $('#formModalLabel').text(title);
                $('#formModal .modal-body').html(html);
                $('#formModal').modal('show');
            }).fail(showError);
        }
        $('#btnNuevo').on('click', function () { openForm("{{ route('admin.zones.create') }}", 'Nueva Zona'); });
        $(document).on('click', '.btnEditar', function () {
            openForm("{{ route('admin.zones.edit', ['zone' => ':id']) }}".replace(':id', $(this).data('id')), 'Editar Zona');
        });

        $(document).on('submit', '#formModal .frmZone', function (e) {
            e.preventDefault();
            if (points.length < 3) { Swal.fire('Perímetro incompleto', 'Trace el perímetro con al menos 3 coordenadas.', 'warning'); return; }
            var form = this, $btn = $(form).find('[type="submit"]').prop('disabled', true);
            $.ajax({
                url: $(form).attr('action'), type: 'POST', data: new FormData(form),
                processData: false, contentType: false, headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (r) {
                    $('#formModal').modal('hide');
                    table.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', r.message, 'success');
                },
                error: showError,
                complete: function () { $btn.prop('disabled', false); }
            });
        });

        // ---------- Visualización del perímetro / mapa de todas las zonas ----------
        var viewMap = null, viewZones = null, viewRequest = null, viewUrl = null, viewFocusId = null;
        function showMap(title, url, focusId) {
            $('#mapModalLabel').text(title);
            viewUrl = url;
            viewFocusId = focusId;
            $('#mapModal').modal('show');
        }
        $('#mapModal').on('shown.bs.modal', function () {
            if (!viewMap) {
                viewMap = L.map('viewMap', { maxBounds: AREA_BOUNDS, minZoom: 10 });
                viewMap.setView(DEFAULT_CENTER, 14);
                addBaseMap(viewMap);
                viewZones = new L.FeatureGroup().addTo(viewMap);
            }
            viewMap.invalidateSize();
            viewZones.clearLayers();
            if (viewRequest) { viewRequest.abort(); }

            var map = viewMap;
            viewRequest = $.get(viewUrl).done(function (r) {
                if (viewMap !== map || !$('#mapModal').hasClass('show')) { return; }
                var zones = r.zones || [r.zone].concat(r.others || []), bounds = L.latLngBounds([]);
                zones.forEach(function (z) {
                    var coordinates = validCoordinates(z.coordinates);
                    if (coordinates.length < 3) { return; }
                    var main = viewFocusId === null || String(z.id) === String(viewFocusId);
                    var poly = L.polygon(coordinates, main
                        ? { color: '#6f42c1', weight: 3, fillOpacity: 0.35 }
                        : { color: '#dc3545', weight: 1, fillOpacity: 0.12 })
                        .bindTooltip(z.name, { permanent: main }).addTo(viewZones);
                    if (main) { bounds.extend(poly.getBounds()); }
                });
                if (bounds.isValid()) { viewMap.fitBounds(bounds, { padding: [30, 30] }); }
                else { viewMap.setView(DEFAULT_CENTER, 14); }
            }).fail(function (xhr, status) {
                if (status !== 'abort') { showError(xhr); }
            });
        });
        $('#mapModal').on('hide.bs.modal', function () {
            if (this.contains(document.activeElement)) { document.activeElement.blur(); }
        });
        $('#btnMapaZonas').on('click', function () { showMap('Mapa de zonas', "{{ route('admin.zones.map') }}", null); });
        $(document).on('click', '.btnPerimetro', function () {
            var id = parseInt($(this).data('id'), 10);
            showMap('Perímetro de la zona', "{{ route('admin.zones.perimeter', ['zone' => ':id']) }}".replace(':id', id), id);
        });

        $(document).on('click', '.btnEliminar', function () {
            var id = $(this).data('id');
            Swal.fire({ title: '¿Está seguro de eliminar?', text: 'Esta acción no se puede revertir.', icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#d33', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(function (res) {
                if (!res.isConfirmed) { return; }
                $.ajax({
                    url: "{{ url('admin/zones') }}/" + id, type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                    success: function (r) { table.ajax.reload(null, false); Swal.fire('Proceso exitoso', r.message, 'success'); },
                    error: showError
                });
            });
        });
    </script>
@stop
