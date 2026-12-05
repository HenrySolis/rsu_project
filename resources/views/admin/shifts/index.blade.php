@extends('adminlte::page')

@section('title', 'Proyecto RSU - Turnos')

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center">
            <h4 class="mb-0">Lista de Turnos</h4>
            <div class="ms-auto ml-auto">
                @can('shifts.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-plus-lg"></i> Nuevo Turno
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Hora de inicio</th>
                        <th>Hora de término</th>
                        <th>Fecha de creación</th>
                        <th>Fecha de actualización</th>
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
                    <h5 class="modal-title" id="formModalLabel">Turno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #formModal .modal-dialog {
            max-width: min(760px, calc(100vw - 2rem));
            margin: 1rem auto;
        }

        #formModal .modal-content,
        #formModal .modal-body {
            overflow-x: hidden;
        }

        #formModal .modal-body {
            padding: 1.25rem 1.5rem;
        }

        .shift-form .form-control {
            border-radius: 6px;
        }
    </style>
@stop

@section('js')
    <script>
        function shiftErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) return Object.values(response.errors).flat().join('\n');
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeShiftHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        var shiftsTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.shifts.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'name' },
                { data: 'description', defaultContent: '-', render: function(data) { return escapeShiftHtml(data || '-'); } },
                { data: 'start_time', render: function(data) { return '<span class="badge bg-success-subtle text-success-emphasis">' + escapeShiftHtml(data) + '</span>'; } },
                { data: 'end_time', render: function(data) { return '<span class="badge bg-danger-subtle text-danger-emphasis">' + escapeShiftHtml(data) + '</span>'; } },
                { data: 'created_at' },
                { data: 'updated_at' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && (rsuCan('shifts.edit') || rsuCan('shifts.delete')),
                    render: function(data) {
                        var html = '';
                        if (typeof rsuCan === 'function' && rsuCan('shifts.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '" title="Editar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('shifts.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '" title="Eliminar"><i class="bi bi-trash3"></i></button>';
                        }
                        return html ? '<div class="d-flex gap-1">' + html + '</div>' : '<span class="text-muted">-</span>';
                    }
                }
            ]
        });

        function openShiftForm(url, title) {
            $.get(url).done(function(response) {
                $('#formModalLabel').text(title);
                $('#formModal .modal-body').html(response);
                $('#formModal').modal('show');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: shiftErrorMessage(error), icon: 'error' });
            });
        }

        $('#btnNuevo').on('click', function() {
            openShiftForm("{{ route('admin.shifts.create') }}", 'Nuevo Turno');
        });

        $(document).on('click', '.btnEditar', function() {
            openShiftForm("{{ url('admin/shifts') }}/" + $(this).data('id') + '/edit', 'Editar Turno');
        });

        $(document).on('submit', '.frmShift', function(event) {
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
                shiftsTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: shiftErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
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
                    url: "{{ url('admin/shifts') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    shiftsTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: shiftErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop