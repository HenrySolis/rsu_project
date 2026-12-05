@extends('adminlte::page')

@section('title', 'Proyecto RSU - Programaciones')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Lista de Programaciones</h4>
        <div class="d-flex flex-wrap gap-2">
            @can('dashboard.view')
            <a href="{{ route('admin.schedules.dashboard') }}" class="btn btn-success"><i class="bi bi-speedometer2"></i> Ir al Dashboard</a>
            @endcan
            @can('scheduling.create')
            <button type="button" class="btn btn-primary" id="btnNuevaProgramacion"><i class="bi bi-plus-lg"></i> Nueva Programación</button>
            <a href="{{ route('admin.schedules.bulk') }}" class="btn btn-danger"><i class="bi bi-calendar2-range"></i> Programación Masiva</a>
            @endcan
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="scheduleFilters" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="filterStartDate">Fecha de inicio</label>
                    <input type="date" id="filterStartDate" class="form-control" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterEndDate">Fecha de fin</label>
                    <input type="date" id="filterEndDate" class="form-control" value="{{ now()->endOfMonth()->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterZone">Zona</label>
                    <select id="filterZone" class="form-select">
                        <option value="all">Todas las zonas</option>
                        @foreach ($zones as $zone)
                            <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterShift">Turno</label>
                    <select id="filterShift" class="form-select">
                        <option value="all">Todos los turnos</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-outline-secondary" id="btnClearScheduleFilters"><i class="bi bi-x-circle"></i> Limpiar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Zona</th>
                        <th>Turno</th>
                        <th>Vehículo</th>
                        <th>Conductor</th>
                        <th>Ayudantes</th>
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
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="formModalLabel"><i class="bi bi-calendar-plus"></i> Nueva Programación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/rsu-admin-shell.css') }}">
    <style>
        .staff-group-days-grid > [class*='col-'] { display: flex; }
        .staff-group-day-option {
            display: flex; align-items: center; gap: 0.625rem; width: 100%; min-height: 2.75rem;
            background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 0.55rem 0.75rem; margin: 0;
        }
        .staff-group-day-option .form-check-input { float: none; position: static; margin: 0; flex-shrink: 0; }
        .staff-group-day-option .form-check-label { float: none; margin: 0; padding: 0; cursor: pointer; }
        .staff-group-search-wrap { position: relative; }
        .staff-group-search-results {
            position: absolute; z-index: 1060; left: 0; right: 0; top: calc(100% + 4px);
            background: #fff; border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.12);
            max-height: 220px; overflow-y: auto;
        }
        .staff-group-search-item { display: block; width: 100%; text-align: left; border: 0; background: transparent; padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f3f5; }
        .staff-group-search-item:hover { background: #f8f9fa; }
        .staff-group-search-name { display: block; font-weight: 600; }
        .staff-group-search-meta { display: block; font-size: 0.82rem; color: #6c757d; }
        .staff-group-search-empty { padding: 0.75rem 0.85rem; color: #6c757d; }
        .staff-group-worker-card {
            position: relative; display: flex; gap: 0.75rem; align-items: flex-start;
            background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%); border: 1px solid #86efac; border-radius: 10px; padding: 0.85rem 2.5rem 0.85rem 0.85rem;
        }
        .staff-group-worker-check {
            width: 2rem; height: 2rem; border-radius: 50%; background: #22c55e; color: #fff;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .staff-group-worker-name { font-weight: 700; color: #14532d; }
        .staff-group-worker-meta, .staff-group-worker-role { font-size: 0.85rem; color: #166534; }
        .staff-group-worker-remove { position: absolute; top: 0.45rem; right: 0.55rem; border: 0; background: transparent; color: #166534; font-size: 1.35rem; line-height: 1; }
        .schedule-group-preview {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 0.85rem 1rem;
        }
        .schedule-status-finalizado { background-color: #d1e7dd; color: #0f5132; }
        .schedule-status-programado { background-color: #cff4fc; color: #055160; }
        .schedule-helpers-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 0.35rem 0.5rem;
            font-size: 0.85rem;
        }
    </style>
@stop

@section('js')
    <script src="{{ asset('js/schedule-form.js') }}?v={{ filemtime(public_path('js/schedule-form.js')) }}"></script>
    <script>
        function scheduleErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) return Object.values(response.errors).flat().join('\n');
            return response.message || 'Ocurrió un error inesperado.';
        }
        function escapeHtml(value) { return $('<div>').text(value ?? '').html(); }

        var schedulesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.schedules.index') }}",
                data: function (payload) {
                    payload.start_date = $('#filterStartDate').val();
                    payload.end_date = $('#filterEndDate').val();
                    payload.zone_id = $('#filterZone').val();
                    payload.shift_id = $('#filterShift').val();
                },
                dataSrc: 'data'
            },
            processing: true,
            order: [[0, 'desc']],
            language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
            columns: [
                { data: 'schedule_date' },
                {
                    data: 'status',
                    render: function (data) {
                        var cls = data === 'Finalizado' ? 'schedule-status-finalizado' : 'schedule-status-programado';
                        return '<span class="badge ' + cls + '">' + escapeHtml(data) + '</span>';
                    }
                },
                { data: 'zone', render: function (d) { return escapeHtml(d || '-'); } },
                {
                    data: 'shift',
                    render: function (d) {
                        return '<span class="badge bg-warning text-dark">' + escapeHtml(d || '-') + '</span>';
                    }
                },
                { data: 'vehicle', render: function (d) { return escapeHtml(d || '-'); } },
                { data: 'driver', render: function (d) { return escapeHtml(d || '-'); } },
                {
                    data: 'helpers',
                    orderable: false,
                    render: function (data) {
                        if (!data || !data.length) return '—';
                        return '<div class="schedule-helpers-box">' + data.map(function (n) { return escapeHtml(n); }).join('<br>') + '</div>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        if (row.status === 'Finalizado') {
                            return '<a class="btn btn-sm btn-primary" href="{{ url('admin/schedules') }}/' + data + '"><i class="bi bi-eye"></i> Ver Detalle</a>';
                        }
                        var html = '';
                        if (typeof rsuCan === 'function' && rsuCan('scheduling.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-warning btnEditSchedule" data-id="' + data + '" title="Modificar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('scheduling.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnDeleteSchedule" data-id="' + data + '" title="Eliminar"><i class="bi bi-slash-circle"></i></button>';
                        }
                        html += '<button type="button" class="btn btn-sm btn-info btnHistorySchedule" data-id="' + data + '" title="Historial"><i class="bi bi-clock-history"></i></button>';
                        if (typeof rsuCan === 'function' && rsuCan('scheduling.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-primary btnFinalizeSchedule" data-id="' + data + '" title="Finalizar"><i class="bi bi-check2-all"></i></button>';
                        }
                        return '<div class="d-flex flex-wrap gap-1">' + html + '</div>';
                    }
                }
            ]
        });

        $('#scheduleFilters').on('change', 'input, select', function () { schedulesTable.ajax.reload(); });
        $('#btnClearScheduleFilters').on('click', function () {
            $('#filterZone').val('all');
            $('#filterShift').val('all');
            schedulesTable.ajax.reload();
        });

        function openScheduleForm(url, title) {
            $.get(url).done(function (html) {
                $('#formModalLabel').html(title);
                $('#formModal .modal-body').html(html);
                $('#formModal').modal('show');
                if (window.initScheduleForm) window.initScheduleForm();
            }).fail(function (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: scheduleErrorMessage(error) });
            });
        }

        $('#btnNuevaProgramacion').on('click', function () {
            openScheduleForm("{{ route('admin.schedules.create') }}", '<i class="bi bi-calendar-plus"></i> Nueva Programación');
        });

        $(document).on('click', '.btnEditSchedule', function () {
            openScheduleForm("{{ url('admin/schedules') }}/" + $(this).data('id') + '/edit', '<i class="bi bi-calendar-plus"></i> Editar Programación');
        });

        $(document).on('submit', '.frmSchedule', function (event) {
            event.preventDefault();
            var form = this;
            var button = $(form).find('#btnSaveSchedule');
            button.prop('disabled', true);
            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function (response) {
                $('#formModal').modal('hide');
                schedulesTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: scheduleErrorMessage(error) });
            }).always(function () {
                button.prop('disabled', false);
            });
        });

        $(document).on('click', '.btnDeleteSchedule', function () {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Eliminar programación?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/schedules') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function (response) {
                    schedulesTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function (error) {
                    Swal.fire({ icon: 'error', title: 'Error', text: scheduleErrorMessage(error) });
                });
            });
        });

        $(document).on('click', '.btnFinalizeSchedule', function () {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ url('admin/schedules') }}/" + id + "/finalize",
                type: 'POST',
                data: { _method: 'PATCH', _token: '{{ csrf_token() }}' }
            }).done(function (response) {
                schedulesTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: scheduleErrorMessage(error) });
            });
        });

        function formatHistoryAction(action) {
            var map = {
                created: { label: 'Creación', cls: 'bg-primary' },
                bulk_created: { label: 'Creación masiva', cls: 'bg-primary' },
                updated: { label: 'Edición', cls: 'bg-info text-dark' },
                rescheduled: { label: 'Reprogramación', cls: 'bg-warning text-dark' },
                bulk_changed: { label: 'Cambio masivo', cls: 'bg-warning text-dark' },
                change_reverted: { label: 'Reversión de cambio', cls: 'bg-secondary' },
                finalized: { label: 'Finalización', cls: 'bg-success' }
            };
            return map[action] || { label: action || 'Registro', cls: 'bg-light text-dark border' };
        }

        $(document).on('click', '.btnHistorySchedule', function () {
            var id = $(this).data('id');
            $.get("{{ url('admin/schedules') }}/" + id + "/history").done(function (response) {
                var rows = (response.data || []).map(function (log) {
                    var badge = formatHistoryAction(log.action);
                    return '<li class="list-group-item px-3 py-3">' +
                        '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">' +
                            '<span class="badge ' + badge.cls + '">' + escapeHtml(badge.label) + '</span>' +
                            '<small class="text-muted text-nowrap"><i class="bi bi-clock"></i> ' + escapeHtml(log.created_at) + ' · <i class="bi bi-person"></i> ' + escapeHtml(log.user) + '</small>' +
                        '</div>' +
                        '<div class="text-dark small lh-base text-start">' + escapeHtml(log.description) + '</div>' +
                    '</li>';
                }).join('');
                Swal.fire({
                    title: 'Historial de cambios',
                    html: '<div style="max-height: 420px; overflow-y: auto;"><ul class="list-group text-start">' + (rows || '<li class="list-group-item text-muted py-3">Sin historial</li>') + '</ul></div>',
                    width: 760,
                    confirmButtonText: 'Cerrar'
                });
            }).fail(function (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: scheduleErrorMessage(error) });
            });
        });
    </script>
@stop
