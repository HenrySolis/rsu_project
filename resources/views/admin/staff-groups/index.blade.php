@extends('adminlte::page')

@section('title', 'Proyecto RSU - Grupos de Personal')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Lista de Grupos de Personal</h4>
            @can('employeegroups.create')
            <button type="button" class="btn btn-primary" id="btnNuevo">
                <i class="bi bi-plus-lg"></i> Nuevo Grupo
            </button>
            @endcan
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Turno</th>
                        <th>Zona</th>
                        <th>Vehículo</th>
                        <th>Conductor</th>
                        <th>Ayudantes</th>
                        <th>Días</th>
                        <th>Estado</th>
                        <th>Fecha Creación</th>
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
                    <h5 class="modal-title d-flex align-items-center gap-2" id="formModalLabel">
                        <i class="bi bi-people-fill"></i> Nuevo Grupo de Personal
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .staff-group-shift-badge {
            border-radius: 999px;
            font-weight: 600;
            padding: 0.35rem 0.75rem;
        }
        .staff-group-vehicle-badge {
            background: #eef1f5;
            color: #495057;
            border-radius: 999px;
            padding: 0.25rem 0.65rem;
            font-size: 0.85rem;
        }
        .staff-group-helper-chip {
            display: inline-block;
            background: #f1f3f5;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 0.15rem 0.45rem;
            margin: 0.1rem 0.15rem 0.1rem 0;
            font-size: 0.82rem;
        }
        .staff-group-day-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 50%;
            background: #0d6efd;
            color: #fff;
            font-size: 0.72rem;
            font-weight: 600;
            margin: 0.1rem;
        }
        .staff-group-status-toggle.btn-success {
            background-color: #d1e7dd;
            border-color: #badbcc;
            color: #0f5132;
        }
        .staff-group-form .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        .staff-group-section-divider {
            border-top: 1px dashed #dee2e6;
        }
        .staff-group-days-grid > [class*='col-'] {
            display: flex;
        }
        .staff-group-day-option {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            width: 100%;
            min-height: 2.75rem;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 0.55rem 0.75rem;
            margin: 0;
        }
        .staff-group-day-option .form-check-input {
            float: none;
            position: static;
            margin: 0;
            flex-shrink: 0;
        }
        .staff-group-day-option .form-check-label {
            float: none;
            margin: 0;
            padding: 0;
            line-height: 1.25;
            cursor: pointer;
        }
        .staff-group-search-wrap {
            position: relative;
        }
        .staff-group-search-results {
            position: absolute;
            z-index: 1060;
            left: 0;
            right: 0;
            top: calc(100% + 4px);
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            max-height: 220px;
            overflow-y: auto;
        }
        .staff-group-search-item {
            display: block;
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid #f1f3f5;
        }
        .staff-group-search-item:hover {
            background: #f8f9fa;
        }
        .staff-group-search-name {
            display: block;
            font-weight: 600;
            color: #212529;
        }
        .staff-group-search-meta {
            display: block;
            font-size: 0.82rem;
            color: #6c757d;
        }
        .staff-group-search-empty {
            padding: 0.75rem 0.85rem;
            color: #6c757d;
            font-size: 0.9rem;
        }
        .staff-group-worker-card {
            position: relative;
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%);
            border: 1px solid #86efac;
            border-radius: 10px;
            padding: 0.85rem 2.5rem 0.85rem 0.85rem;
        }
        .staff-group-worker-check {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            background: #22c55e;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .staff-group-worker-name {
            font-weight: 700;
            color: #14532d;
        }
        .staff-group-worker-meta,
        .staff-group-worker-role {
            font-size: 0.85rem;
            color: #166534;
        }
        .staff-group-worker-availability {
            margin-top: 0.25rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: #15803d;
        }
        .staff-group-worker-remove {
            position: absolute;
            top: 0.45rem;
            right: 0.55rem;
            border: 0;
            background: transparent;
            color: #166534;
            font-size: 1.35rem;
            line-height: 1;
        }
    </style>
@stop

@section('js')
    <script src="{{ asset('js/staff-group-form.js') }}?v={{ filemtime(public_path('js/staff-group-form.js')) }}"></script>
    <script>
        function staffGroupErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) return Object.values(response.errors).flat().join('\n');
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeStaffGroupHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function shiftBadgeClass(shiftName) {
            var name = (shiftName || '').toLowerCase();
            if (name.indexOf('mañana') !== -1 || name.indexOf('manana') !== -1) return 'bg-warning text-dark';
            if (name.indexOf('tarde') !== -1) return 'bg-info text-dark';
            if (name.indexOf('noche') !== -1) return 'bg-dark';
            return 'bg-secondary';
        }

        var staffGroupsTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.staff-groups.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            order: [[0, 'asc']],
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'name', render: function(data) { return '<strong>' + escapeStaffGroupHtml(data) + '</strong>'; } },
                {
                    data: 'shift',
                    render: function(data) {
                        return '<span class="badge staff-group-shift-badge ' + shiftBadgeClass(data) + '">' + escapeStaffGroupHtml(data) + '</span>';
                    }
                },
                { data: 'zone', render: function(data) { return escapeStaffGroupHtml(data || '-'); } },
                {
                    data: 'vehicle',
                    render: function(data) {
                        return '<span class="staff-group-vehicle-badge">' + escapeStaffGroupHtml(data || '-') + '</span>';
                    }
                },
                { data: 'driver', render: function(data) { return escapeStaffGroupHtml(data || '-'); } },
                {
                    data: 'helpers',
                    orderable: false,
                    defaultContent: '-',
                    render: function(data) {
                        if (!data || !data.length) return '<span class="text-muted">—</span>';
                        return data.map(function(name) {
                            return '<span class="staff-group-helper-chip">' + escapeStaffGroupHtml(name) + '</span>';
                        }).join('');
                    }
                },
                {
                    data: 'weekday_labels',
                    orderable: false,
                    render: function(data) {
                        if (!data || !data.length) return '-';
                        return data.map(function(label) {
                            return '<span class="staff-group-day-badge">' + escapeStaffGroupHtml(label) + '</span>';
                        }).join('');
                    }
                },
                {
                    data: 'status',
                    orderable: false,
                    render: function(data, type, row) {
                        var active = data === 'Activo';
                        if (typeof rsuCan !== 'function' || !rsuCan('employeegroups.edit')) {
                            return '<span class="badge ' + (active ? 'bg-success' : 'bg-secondary') + '">' + escapeStaffGroupHtml(data) + '</span>';
                        }
                        return '<button type="button" class="btn btn-sm staff-group-status-toggle ' +
                            (active ? 'btn-success' : 'btn-outline-secondary') +
                            '" data-id="' + row.id + '" title="' + (active ? 'Clic para desactivar' : 'Clic para activar') + '">' +
                            '<i class="bi ' + (active ? 'bi-toggle-on' : 'bi-toggle-off') + '"></i> ' +
                            escapeStaffGroupHtml(data) +
                            '</button>';
                    }
                },
                { data: 'created_at' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && (rsuCan('employeegroups.edit') || rsuCan('employeegroups.delete')),
                    render: function(data) {
                        var html = '';
                        if (typeof rsuCan === 'function' && rsuCan('employeegroups.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-warning btnEditar" data-id="' + data + '" title="Editar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('employeegroups.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '" title="Eliminar"><i class="bi bi-trash3"></i></button>';
                        }
                        return html ? '<div class="d-flex gap-1">' + html + '</div>' : '<span class="text-muted">-</span>';
                    }
                }
            ]
        });

        function openStaffGroupForm(url, titleHtml) {
            $.get(url).done(function(response) {
                $('#formModalLabel').html(titleHtml);
                $('#formModal .modal-body').html(response);
                $('#formModal').modal('show');
                if (typeof window.initStaffGroupForm === 'function') {
                    window.initStaffGroupForm();
                }
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: staffGroupErrorMessage(error), icon: 'error' });
            });
        }

        $('#btnNuevo').on('click', function() {
            openStaffGroupForm(
                "{{ route('admin.staff-groups.create') }}",
                '<i class="bi bi-people-fill"></i> Nuevo Grupo de Personal'
            );
        });

        $(document).on('click', '.btnEditar', function() {
            openStaffGroupForm(
                "{{ url('admin/staff-groups') }}/" + $(this).data('id') + '/edit',
                '<i class="bi bi-people-fill"></i> Editar Grupo de Personal'
            );
        });

        function buildConflictHtml(conflict) {
            var items = (conflict && conflict.items) ? conflict.items : [];
            if (!items.length) return '';

            var listHtml = items.map(function(item) {
                return '<li class="mb-1">' +
                    '<strong>' + escapeStaffGroupHtml(item.group_name) + '</strong> ' +
                    '(Zona: <strong>' + escapeStaffGroupHtml(item.zone_name) + '</strong>, ' +
                    'Turno: <strong>' + escapeStaffGroupHtml(item.shift_name) + '</strong>, ' +
                    'Días que se cruzan: <strong>' + escapeStaffGroupHtml(item.days_text) + '</strong>)' +
                    '</li>';
            }).join('');

            return '<div class="text-start">' +
                '<p class="mb-2">Ya existe al menos un grupo <strong>Activo</strong> que comparte la misma Zona, Turno y día(s):</p>' +
                '<ul class="mb-0 ps-3">' + listHtml + '</ul>' +
                '</div>';
        }

        function submitStaffGroupForm(form) {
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
                staffGroupsTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                var response = error.responseJSON || {};
                if (error.status === 422 && response.conflict && response.conflict.items && response.conflict.items.length) {
                    var html = buildConflictHtml(response.conflict);
                    if (response.conflict.can_save_as_inactive) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Conflicto de grupo activo',
                            html: html + '<p class="mt-3 mb-0 text-start">¿Desea guardarlo igualmente como <strong>Inactivo</strong>?</p>',
                            showCancelButton: true,
                            confirmButtonText: 'Sí, guardar como Inactivo',
                            cancelButtonText: 'Cancelar'
                        }).then(function(result) {
                            if (result.isConfirmed) {
                                $(form).find('[name="status"]').val('Inactivo');
                                submitStaffGroupForm(form);
                            }
                        });
                        return;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'No se puede activar el grupo',
                        html: html + '<p class="mt-3 mb-0 text-start">Cambie la zona, el turno o los días, o desactive primero el grupo en conflicto.</p>'
                    });
                    return;
                }

                Swal.fire({ title: 'Ocurrió un error', text: staffGroupErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        }

        $(document).on('submit', '.frmStaffGroup', function(event) {
            event.preventDefault();
            submitStaffGroupForm(this);
        });

        $(document).on('click', '.staff-group-status-toggle', function() {
            var button = $(this);
            var id = button.data('id');
            button.prop('disabled', true);
            $.ajax({
                url: "{{ url('admin/staff-groups') }}/" + id + "/status",
                type: 'POST',
                data: {
                    _method: 'PATCH',
                    _token: '{{ csrf_token() }}'
                },
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function(response) {
                staffGroupsTable.ajax.reload(null, false);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: response.message, showConfirmButton: false, timer: 2200 });
            }).fail(function(error) {
                var response = error.responseJSON || {};
                if (error.status === 422 && response.conflict && response.conflict.items && response.conflict.items.length) {
                    var html = buildConflictHtml(response.conflict);
                    Swal.fire({
                        icon: 'error',
                        title: 'No se puede activar el grupo',
                        html: html + '<p class="mt-3 mb-0 text-start">Resuelva el cruce (cambiando zona, turno, días o desactivando el otro grupo) antes de activarlo.</p>'
                    });
                    return;
                }
                Swal.fire({ title: 'Ocurrió un error', text: staffGroupErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Eliminar grupo de personal?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/staff-groups') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    staffGroupsTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: staffGroupErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop
