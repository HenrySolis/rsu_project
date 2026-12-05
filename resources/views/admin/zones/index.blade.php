@extends('adminlte::page')

@section('title', 'Proyecto RSU - Zonas')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Lista de Zonas</h4>
            <div class="d-flex gap-2">
                @can('zones.map-view')
                <a href="{{ route('admin.zones.map') }}" class="btn btn-success">
                    <i class="bi bi-map"></i> Ver Mapa de Zonas
                </a>
                @endcan
                @can('zones.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-plus-lg"></i> Nueva Zona
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Distrito</th>
                        <th>Provincia</th>
                        <th>Departamento</th>
                        <th>Descripción</th>
                        <th>Coordenadas</th>
                        <th>Residuos (kg/día)</th>
                        <th>Estado</th>
                        <th>Fecha de creación</th>
                        <th>Acciones</th>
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
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header text-white" style="background:#073b67">
                    <h5 class="modal-title" id="mapModalLabel"><i class="bi bi-map"></i> Perímetro de la Zona</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="mapModalBody"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css">
    <style>
        #formModal .modal-dialog,
        #mapModal .modal-dialog {
            max-width: min(1200px, calc(100vw - 1.5rem));
        }

        .zone-form .form-control,
        .zone-form .form-select {
            border-radius: 6px;
        }

        .zone-form .select2-container .select2-selection--single {
            height: 38px;
            border-color: #ced4da;
        }

        .zone-form .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .zone-form .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .zone-map {
            width: 100%;
            height: 430px;
            min-height: 320px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #e8edf0;
            z-index: 0;
        }

        .zone-map-viewer {
            height: min(68vh, 680px);
            min-height: 360px;
        }

        .zone-map-used-legend {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 12px;
            padding: 10px 12px;
            border: 1px solid #dbeafe;
            border-radius: 6px;
            background: #f8fbff;
            font-size: 0.82rem;
        }

        .zone-map-used-legend:empty {
            display: none;
        }

        .zone-map-used-legend-title {
            font-weight: 800;
            color: #073b67;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            font-size: 0.72rem;
        }

        .zone-used-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #fff;
            border: 1px solid #e2e8f0;
            font-weight: 600;
            color: #334155;
        }

        .zone-used-swatch {
            width: 12px;
            height: 12px;
            border-radius: 2px;
            border: 1px solid rgba(15, 23, 42, 0.15);
            flex-shrink: 0;
        }

        .zone-used-leaflet-popup .leaflet-popup-content {
            margin: 10px 12px;
            line-height: 1.35;
        }

        .zone-viewer-layout {
            display: grid;
            grid-template-columns: minmax(190px, 260px) minmax(0, 1fr);
            gap: 16px;
        }

        .zone-viewer-data {
            border-right: 1px solid #e2e8f0;
            padding-right: 16px;
        }

        .zone-viewer-data h6 {
            margin: 0 0 12px;
            font-weight: 700;
        }

        .zone-viewer-data dl {
            margin: 0;
        }

        .zone-viewer-data dt {
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .zone-viewer-data dd {
            margin: 0 0 12px;
            overflow-wrap: anywhere;
        }

        @media (max-width: 767px) {
            .zone-map {
                height: 55vh;
                min-height: 300px;
            }

            .zone-viewer-layout {
                grid-template-columns: 1fr;
            }

            .zone-viewer-data {
                border-right: 0;
                border-bottom: 1px solid #e2e8f0;
                padding: 0 0 12px;
            }
        }
    </style>
@stop

@section('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    <script src="{{ asset('js/zones-map-layers.js') }}?v={{ filemtime(public_path('js/zones-map-layers.js')) }}"></script>
    <script>
        function zoneErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) return Object.values(response.errors).flat().join('\n');
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeZoneHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        var zonesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.zones.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'name' },
                { data: 'district' },
                { data: 'province' },
                { data: 'department' },
                { data: 'description', defaultContent: '-', render: function(data) { return escapeZoneHtml(data || '-'); } },
                { data: 'coordinate_count', render: function(data) { return '<span class="badge bg-info">' + data + ' puntos</span>'; } },
                { data: 'average_waste', render: function(data) { return Number(data).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); } },
                {
                    data: 'status',
                    render: function(data) {
                        var color = data === 'Activo' ? 'success' : 'secondary';
                        return '<span class="badge bg-' + color + '">' + escapeZoneHtml(data) + '</span>';
                    }
                },
                { data: 'created_at' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    render: function(data) {
                        var html = '<button type="button" class="btn btn-sm btn-success btnVerMapa" data-id="' + data + '" title="Ver perímetro"><i class="bi bi-map"></i></button>';
                        if (typeof rsuCan === 'function' && rsuCan('zones.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '" title="Editar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('zones.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '" title="Eliminar"><i class="bi bi-trash3"></i></button>';
                        }
                        return '<div class="d-flex gap-1">' + html + '</div>';
                    }
                }
            ]
        });

        var editorMap = null;
        var editorPolygon = null;
        var editorLayer = null;
        var editorReferenceZones = [];
        var viewerMap = null;

        function openZoneForm(url, title) {
            $.get(url).done(function(response) {
                $('#formModalLabel').text(title);
                $('#formModal .modal-body').html(response);
                $('#formModal').modal('show');
                initializeUbigeoSelects();
                window.setTimeout(function() { initializeZoneEditor(); }, 150);
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: zoneErrorMessage(error), icon: 'error' });
            });
        }

        $('#btnNuevo').on('click', function() {
            openZoneForm("{{ route('admin.zones.create') }}", 'Nueva Zona');
        });

        function initializeUbigeoSelects() {
            var $department = $('#department_id');
            var $province = $('#province_id');
            var $district = $('#district_id');

            if (!$department.length) return;

            if ($.fn.select2) {
                $('.ubigeo-select').select2({
                    width: '100%',
                    dropdownParent: $('#formModal'),
                    language: {
                        noResults: function() { return 'No se encontraron resultados'; },
                        searching: function() { return 'Buscando...'; }
                    }
                });
            }

            function loadOptions($select, url, placeholder) {
                $select.prop('disabled', true).empty().append(new Option(placeholder, '', true, true)).trigger('change');
                return $.getJSON(url).done(function(response) {
                    (response.data || []).forEach(function(option) {
                        $select.append(new Option(option.name, option.id, false, false));
                    });
                    $select.prop('disabled', false).trigger('change.select2');
                }).fail(function() {
                    Swal.fire({ title: 'No se pudo cargar el catálogo', text: 'Verifique la conexión con el servidor e inténtelo nuevamente.', icon: 'error' });
                });
            }

            $department.off('change.ubigeo').on('change.ubigeo', function() {
                var departmentId = $(this).val();
                $district.prop('disabled', true).empty().append(new Option('Buscar distrito...', '', true, true)).trigger('change');
                if (!departmentId) {
                    $province.prop('disabled', true).empty().append(new Option('Buscar provincia...', '', true, true)).trigger('change');
                    return;
                }
                loadOptions($province, "{{ url('admin/ubigeo/departments') }}/" + departmentId + '/provinces', 'Buscar provincia...');
            });

            $province.off('change.ubigeo').on('change.ubigeo', function() {
                var provinceId = $(this).val();
                if (!provinceId) {
                    $district.prop('disabled', true).empty().append(new Option('Buscar distrito...', '', true, true)).trigger('change');
                    return;
                }
                loadOptions($district, "{{ url('admin/ubigeo/provinces') }}/" + provinceId + '/districts', 'Buscar distrito...');
            });
        }

        $(document).on('click', '.btnEditar', function() {
            openZoneForm("{{ url('admin/zones') }}/" + $(this).data('id') + '/edit', 'Editar Zona');
        });

        function validCoordinateRows() {
            var points = [];
            $('#coordinateRows .coordinate-row').each(function() {
                var latitude = parseFloat($(this).find('.coordinate-latitude').val());
                var longitude = parseFloat($(this).find('.coordinate-longitude').val());
                if (Number.isFinite(latitude) && Number.isFinite(longitude) && latitude >= -90 && latitude <= 90 && longitude >= -180 && longitude <= 180) {
                    points.push({ latitude: latitude, longitude: longitude });
                }
            });
            return points;
        }

        function getOverlappingReferenceZones() {
            if (!window.RsuZoneMapLayers) {
                return [];
            }
            var refs = editorReferenceZones;
            if (!refs.length) {
                try {
                    refs = JSON.parse($('#zoneMap').attr('data-reference-zones') || '[]');
                } catch (error) {
                    refs = [];
                }
            }
            if (!refs.length) {
                return [];
            }
            return window.RsuZoneMapLayers.findOverlappingZones(validCoordinateRows(), refs);
        }

        function updateZoneOverlapWarning() {
            var $warning = $('#zoneOverlapWarning');
            if (!$warning.length) return [];

            var overlaps = getOverlappingReferenceZones();
            if (!overlaps.length) {
                $warning.addClass('d-none').empty();
                return [];
            }

            var names = overlaps.map(function(zone) {
                return escapeZoneHtml(zone.name);
            }).join(', ');

            $warning
                .html('<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Advertencia de superposición:</strong> el perímetro se superpone con: <strong>' + names + '</strong>. Puedes ajustarlo o continuar bajo confirmación.')
                .removeClass('d-none');

            return overlaps;
        }

        function refreshEditorPolygon(fit) {
            if (!editorMap || !editorLayer) return;
            editorLayer.clearLayers();
            var points = validCoordinateRows();
            if (points.length >= 3) {
                editorPolygon = L.polygon(points.map(function(point) { return [point.latitude, point.longitude]; }), {
                    color: '#b91c1c',
                    weight: 4,
                    fillColor: '#ef4444',
                    fillOpacity: 0.28,
                    dashArray: '1'
                }).addTo(editorLayer);
                if (fit) editorMap.fitBounds(editorPolygon.getBounds(), { padding: [18, 18], maxZoom: 16 });
            } else {
                editorPolygon = null;
            }
            updateZoneOverlapWarning();
        }

        function writeCoordinateRows(points) {
            var $container = $('#coordinateRows').empty();
            points.forEach(function(point, index) {
                var row = $('<div class="row g-2 align-items-center coordinate-row mb-2">' +
                    '<div class="col-6"><input type="number" step="any" min="-90" max="90" class="form-control coordinate-latitude" placeholder="Latitud" aria-label="Latitud ' + (index + 1) + '"></div>' +
                    '<div class="col-6 d-flex gap-2"><input type="number" step="any" min="-180" max="180" class="form-control coordinate-longitude" placeholder="Longitud" aria-label="Longitud ' + (index + 1) + '">' +
                    '<button type="button" class="btn btn-danger btnRemoveCoordinate" title="Eliminar coordenada" aria-label="Eliminar coordenada"><i class="bi bi-trash3"></i></button></div></div>');
                row.find('.coordinate-latitude').attr('name', 'coordinates[' + index + '][latitude]').val(point.latitude);
                row.find('.coordinate-longitude').attr('name', 'coordinates[' + index + '][longitude]').val(point.longitude);
                $container.append(row);
            });
            refreshEditorPolygon(false);
        }

        function initializeZoneEditor() {
            var $mapElement = $('#zoneMap');
            if (!$mapElement.length || !window.L || $mapElement.data('initialized')) return;
            $mapElement.data('initialized', true);

            var references = [];
            var currentCoordinates = [];
            try {
                references = JSON.parse($mapElement.attr('data-reference-zones') || '[]');
                currentCoordinates = JSON.parse($mapElement.attr('data-current-coordinates') || '[]');
            } catch (error) {
                references = [];
            }
            editorReferenceZones = references;

            editorMap = L.map($mapElement[0]).setView([-6.7535, -79.8435], 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(editorMap);

            var bounds = window.RsuZoneMapLayers
                ? window.RsuZoneMapLayers.addUsedZoneLayers(editorMap, references, escapeZoneHtml)
                : [];

            var $legend = $('#zoneMapUsedLegend');
            if ($legend.length && window.RsuZoneMapLayers) {
                var legendItems = window.RsuZoneMapLayers.legendHtml(references, escapeZoneHtml);
                $legend.html(legendItems
                    ? '<span class="zone-map-used-legend-title">Zonas ya utilizadas</span>' + legendItems
                    : '');
            }

            editorLayer = new L.FeatureGroup().addTo(editorMap);
            if (currentCoordinates.length >= 3) {
                editorPolygon = L.polygon(currentCoordinates.map(function(point) { return [point.latitude, point.longitude]; }), {
                    color: '#b91c1c',
                    weight: 4,
                    fillColor: '#ef4444',
                    fillOpacity: 0.28,
                    dashArray: '1'
                }).addTo(editorLayer);
                bounds.push(editorPolygon.getBounds());
            }

            if (window.L.drawLocal) {
                L.drawLocal.draw.toolbar.buttons.polygon = 'Dibujar perímetro';
                L.drawLocal.draw.handlers.polygon.tooltip.start = 'Haz clic para comenzar a dibujar el perímetro.';
                L.drawLocal.draw.handlers.polygon.tooltip.cont = 'Haz clic para continuar trazando el perímetro.';
                L.drawLocal.draw.handlers.polygon.tooltip.end = 'Haz clic en el primer punto para cerrar el perímetro.';
                L.drawLocal.edit.toolbar.buttons.edit = 'Editar perímetro';
                L.drawLocal.edit.toolbar.buttons.remove = 'Eliminar perímetro';
            }

            editorMap.addControl(new L.Control.Draw({
                position: 'topleft',
                draw: {
                    polygon: { allowIntersection: false, showArea: true, shapeOptions: { color: '#b91c1c', weight: 4, fillColor: '#ef4444', fillOpacity: 0.28 } },
                    polyline: false,
                    rectangle: false,
                    circle: false,
                    circlemarker: false,
                    marker: false
                },
                edit: { featureGroup: editorLayer, remove: true }
            }));

            editorMap.on(L.Draw.Event.CREATED, function(event) {
                editorLayer.clearLayers();
                var latLngs = event.layer.getLatLngs()[0];
                writeCoordinateRows(latLngs.map(function(point) { return { latitude: point.lat, longitude: point.lng }; }));
                if (editorPolygon) editorMap.fitBounds(editorPolygon.getBounds(), { padding: [18, 18], maxZoom: 16 });
            });
            editorMap.on(L.Draw.Event.EDITED, function() {
                if (editorPolygon) {
                    writeCoordinateRows(editorPolygon.getLatLngs()[0].map(function(point) { return { latitude: point.lat, longitude: point.lng }; }));
                }
            });
            editorMap.on(L.Draw.Event.DELETED, function() {
                editorPolygon = null;
                writeCoordinateRows([]);
            });

            if (bounds.length) editorMap.fitBounds(L.latLngBounds(bounds), { padding: [18, 18], maxZoom: 15 });
            updateZoneOverlapWarning();
            window.setTimeout(function() { editorMap.invalidateSize(); }, 100);
        }

        $('#formModal').on('hidden.bs.modal', function() {
            if (editorMap) editorMap.remove();
            editorMap = null;
            editorPolygon = null;
            editorLayer = null;
            editorReferenceZones = [];
        });

        $(document).on('click', '#btnAddCoordinate', function() {
            var count = $('#coordinateRows .coordinate-row').length;
            var row = $('<div class="row g-2 align-items-center coordinate-row mb-2">' +
                '<div class="col-6"><input type="number" step="any" min="-90" max="90" class="form-control coordinate-latitude" name="coordinates[' + count + '][latitude]" placeholder="Latitud" aria-label="Latitud ' + (count + 1) + '"></div>' +
                '<div class="col-6 d-flex gap-2"><input type="number" step="any" min="-180" max="180" class="form-control coordinate-longitude" name="coordinates[' + count + '][longitude]" placeholder="Longitud" aria-label="Longitud ' + (count + 1) + '">' +
                '<button type="button" class="btn btn-danger btnRemoveCoordinate" title="Eliminar coordenada" aria-label="Eliminar coordenada"><i class="bi bi-trash3"></i></button></div></div>');
            $('#coordinateRows').append(row);
        });

        $(document).on('input', '.coordinate-latitude, .coordinate-longitude', function() {
            refreshEditorPolygon(false);
        });

        $(document).on('click', '.btnRemoveCoordinate', function() {
            $(this).closest('.coordinate-row').remove();
            $('#coordinateRows .coordinate-row').each(function(index) {
                $(this).find('.coordinate-latitude').attr('name', 'coordinates[' + index + '][latitude]');
                $(this).find('.coordinate-longitude').attr('name', 'coordinates[' + index + '][longitude]');
            });
            refreshEditorPolygon(false);
        });

        $(document).on('click', '#btnClearCoordinates', function() {
            if (editorLayer) editorLayer.clearLayers();
            editorPolygon = null;
            writeCoordinateRows([]);
        });

        function submitZoneForm(form) {
            var button = $(form).find('[type="submit"]');
            button.prop('disabled', true);
            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function(response) {
                $('#formModal').modal('hide');
                zonesTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: zoneErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        }

        $(document).on('submit', '.frmZone', function(event) {
            event.preventDefault();
            var form = this;
            var overlaps = getOverlappingReferenceZones();

            if (!overlaps.length) {
                submitZoneForm(form);
                return;
            }

            var isEdit = String($(form).find('input[name="_method"]').val() || '').toUpperCase() === 'PUT';
            var zoneNames = overlaps.map(function(zone) {
                return escapeZoneHtml(zone.name);
            }).join(', ');

            Swal.fire({
                title: 'Advertencia de superposición',
                html: 'Esta zona se superpone con: <strong>' + zoneNames + '</strong>.<br>¿Desea ' + (isEdit ? 'actualizar' : 'registrar') + ' igualmente?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: isEdit ? 'Sí, actualizar igualmente' : 'Sí, registrar igualmente',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (result.isConfirmed) {
                    submitZoneForm(form);
                }
            });
        });

        function initializeViewerMap(container, zone, references) {
            if (!window.L) {
                $(container).text('No se pudo cargar la biblioteca del mapa. Verifique su conexión e inténtelo de nuevo.');
                return null;
            }
            var map = L.map(container).setView([-6.77, -79.84], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            var bounds = window.RsuZoneMapLayers
                ? window.RsuZoneMapLayers.addUsedZoneLayers(map, references || [], escapeZoneHtml)
                : [];
            var zonePoints = (zone.coordinates || []).map(function(point) { return [point.latitude, point.longitude]; });
            if (zonePoints.length >= 3) {
                var selected = L.polygon(zonePoints, {
                    color: '#2563eb',
                    weight: 3,
                    fillColor: '#60a5fa',
                    fillOpacity: 0.32
                }).addTo(map);
                selected.bindPopup('<strong>' + escapeZoneHtml(zone.name) + '</strong><br>' + escapeZoneHtml(zone.district) + ', ' + escapeZoneHtml(zone.province));
                bounds.push(selected.getBounds());
            }
            if (bounds.length) map.fitBounds(L.latLngBounds(bounds), { padding: [20, 20], maxZoom: 16 });
            window.setTimeout(function() { map.invalidateSize(); }, 120);
            return map;
        }

        $(document).on('click', '.btnVerMapa', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ url('admin/zones') }}/" + id,
                type: 'GET',
                dataType: 'json',
                headers: { 'Accept': 'application/json' }
            }).done(function(response) {
                var zone = response.zone;
                $('#mapModalLabel').html('<i class="bi bi-map"></i> ' + escapeZoneHtml(zone.name));
                $('#mapModalBody').html(
                    '<div class="zone-viewer-layout">' +
                    '<aside class="zone-viewer-data"><h6>' + escapeZoneHtml(zone.name) + '</h6>' +
                    '<dl><dt>Ubicación</dt><dd>' + escapeZoneHtml(zone.district) + ', ' + escapeZoneHtml(zone.province) + ', ' + escapeZoneHtml(zone.department) + '</dd>' +
                    '<dt>Estado</dt><dd>' + escapeZoneHtml(zone.status) + '</dd>' +
                    '<dt>Residuos promedio</dt><dd>' + Number(zone.average_waste).toLocaleString('es-PE', { minimumFractionDigits: 2 }) + ' kg/día</dd>' +
                    '<dt>Puntos del perímetro</dt><dd>' + zone.coordinate_count + '</dd>' +
                    '<dt>Descripción</dt><dd>' + escapeZoneHtml(zone.description || 'Sin descripción') + '</dd></dl></aside>' +
                    '<div><h6 class="small text-uppercase fw-bold"><i class="bi bi-geo-alt"></i> Visualización en mapa</h6><div id="zoneViewerMap" class="zone-map zone-map-viewer"></div></div>' +
                    '</div>'
                );
                $('#mapModal').modal('show');
                window.setTimeout(function() {
                    if (viewerMap) viewerMap.remove();
                    viewerMap = initializeViewerMap(document.getElementById('zoneViewerMap'), zone, response.reference_zones);
                }, 150);
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: zoneErrorMessage(error), icon: 'error' });
            });
        });

        $('#mapModal').on('hidden.bs.modal', function() {
            if (viewerMap) viewerMap.remove();
            viewerMap = null;
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'Se eliminará la zona y su perímetro.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/zones') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    zonesTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: zoneErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop