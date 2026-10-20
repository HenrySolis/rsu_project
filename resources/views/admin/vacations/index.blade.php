@extends('adminlte::page')

@section('title', 'Proyecto RSU - Vacaciones')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Lista de Vacaciones</h4>
            <div class="d-flex align-items-center gap-2">
                <label for="vacationYear" class="mb-0">Año</label>
                <select id="vacationYear" class="form-select" style="width: auto">
                    @for ($optionYear = now()->year - 1; $optionYear <= now()->year + 1; $optionYear++)
                        <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                    @endfor
                </select>
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-plus-lg"></i> Nueva Solicitud
                </button>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha solicitud</th>
                        <th>Fecha de inicio</th>
                        <th>Fecha de fin</th>
                        <th>Días</th>
                        <th>Estado</th>
                        <th>Días disponibles</th>
                        <th>Notas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Solicitud de Vacaciones</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .vacation-form .form-control,
        .vacation-form .form-select {
            border-radius: 6px;
        }
    </style>
@stop

@section('js')
    <script>
        function vacationErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeVacationHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        var vacationTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.vacations.index') }}",
                data: function(data) {
                    data.year = $('#vacationYear').val();
                },
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'dni' },
                { data: 'employee_name' },
                { data: 'created_at' },
                { data: 'start_date' },
                { data: 'end_date' },
                { data: 'days_requested' },
                {
                    data: 'status',
                    render: function(data) {
                        var colors = { Pendiente: 'warning', Aprobada: 'success', Rechazada: 'danger' };
                        return '<span class="badge bg-' + (colors[data] || 'secondary') + '">' + escapeVacationHtml(data) + '</span>';
                    }
                },
                { data: 'available_days', render: function(data) { return escapeVacationHtml(data) + ' días'; } },
                { data: 'notes', defaultContent: '-', render: function(data) { return escapeVacationHtml(data || '-'); } },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        if (row.status !== 'Pendiente') return '<span class="text-muted">-</span>';
                        return '<div class="d-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-success btnAprobar" data-id="' + row.id + '" title="Aprobar"><i class="bi bi-check-lg"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-danger btnRechazar" data-id="' + row.id + '" title="Rechazar"><i class="bi bi-x-lg"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + row.id + '" title="Editar"><i class="bi bi-pencil-square"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + row.id + '" title="Eliminar"><i class="bi bi-trash3"></i></button>' +
                            '</div>';
                    }
                }
            ]
        });

        $('#vacationYear').on('change', function() {
            vacationTable.ajax.reload();
        });

        $('#btnNuevo').on('click', function() {
            $.get("{{ route('admin.vacations.create') }}")
                .done(function(response) {
                    $('#formModalLabel').text('Nueva Solicitud de Vacaciones');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                })
                .fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');
            $.get("{{ url('admin/vacations') }}/" + id + '/edit')
                .done(function(response) {
                    $('#formModalLabel').text('Editar Solicitud de Vacaciones');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                })
                .fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
        });

        $(document).on('submit', '.frmVacation', function(event) {
            event.preventDefault();
            var form = this;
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
                vacationTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        });

        function updateVacationStatus(id, action, confirmation) {
            Swal.fire({
                title: confirmation,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, continuar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/vacations') }}/" + id + '/' + action,
                    type: 'POST',
                    data: { _method: 'PATCH', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    vacationTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
            });
        }

        $(document).on('click', '.btnAprobar', function() {
            updateVacationStatus($(this).data('id'), 'approve', '¿Desea aprobar esta solicitud?');
        });

        $(document).on('click', '.btnRechazar', function() {
            updateVacationStatus($(this).data('id'), 'reject', '¿Desea rechazar esta solicitud?');
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/vacations') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    vacationTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop