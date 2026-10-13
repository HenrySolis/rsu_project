@extends('adminlte::page')

@section('title', 'Proyecto RSU - Asistencias')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Control de Asistencias</h4>
            <div class="ms-auto ml-auto">
                <a href="{{ route('admin.attendances.kiosk') }}" target="_blank" class="btn btn-warning me-2 text-dark fw-bold">
                    <i class="bi bi-display"></i> Kiosco de Marcación
                </a>
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-clipboard2-check-fill"></i> Registro Manual
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Turno</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th width="20">Editar</th>
                        <th width="20">Eliminar</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="formModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Asistencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .attendance-form .form-control, .attendance-form .form-select {
            border-radius: 8px;
        }
    </style>
@stop

@section('js')
    <script>
        function escapeHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function mensajeError(err) {
            var response = err.responseJSON || {};
            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        var attendancesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.attendances.index') }}",
                dataSrc: 'data'
            },
            processing: false,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'dni' },
                { data: 'employee_name' },
                { data: 'date' },
                { data: 'time' },
                { data: 'shift' },
                { 
                    data: 'type',
                    render: function(data) {
                        var color = data === 'Entrada' ? 'success' : 'secondary';
                        var icon = data === 'Entrada' ? 'box-arrow-in-right' : 'box-arrow-left';
                        return '<span class="badge bg-' + color + '"><i class="bi bi-' + icon + '"></i> ' + escapeHtml(data) + '</span>';
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        var color = data === 'Presente' ? 'primary' : 'danger';
                        return '<span class="badge bg-' + color + '">' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    render: function(data) {
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    render: function(data) {
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.attendances.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Registro Manual de Asistencia');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('admin.attendances.edit', ['attendance' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Asistencia');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        // ---- Actualización automática: consulta nuevas marcaciones (p. ej. del kiosco) cada 5 s ----
        var REFRESH_MS = 5000;
        function autoRefresh() {
            // No recargar si la pestaña está oculta, hay un modal abierto o se está cargando la tabla.
            if (document.hidden || $('.modal.show').length || $.fn.dataTable.isDataTable('#DataTable') === false) { return; }
            attendancesTable.ajax.reload(null, false); // false = conserva página y orden actuales
        }
        setInterval(autoRefresh, REFRESH_MS);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { autoRefresh(); } });

        $(document).on('submit', '#formModal .frmAttendance', function(e) {
            e.preventDefault();
            var form = this;
            var $button = $(form).find('[type="submit"]');
            var formData = new FormData(form);
            $button.prop('disabled', true);

            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    $('#formModal').modal('hide');
                    attendancesTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro?',
                text: 'Se eliminará este registro de asistencia.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/attendances') }}/" + id,
                        type: 'POST',
                        data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            attendancesTable.ajax.reload(null, false);
                            Swal.fire('Eliminado', response.message, 'success');
                        },
                        error: function(err) {
                            Swal.fire({ title: 'Error', text: mensajeError(err), icon: 'error' });
                        }
                    });
                }
            });
        });
    </script>
@stop