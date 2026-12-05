@extends('adminlte::page')

@section('title', 'Proyecto RSU - Tipos de Personal')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Tipos de Personal</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                @can('employeetypes.create')
                <button type="button" class="btn btn-success" id="btnNuevo">
                    <i class="bi bi-cloud-plus"></i> Nuevo Tipo
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Creación</th>
                        <th>Actualización</th>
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
                    <h5 class="modal-title" id="formModalLabel">Tipo de Personal</h5>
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
        #formModal .modal-dialog {
            max-width: min(760px, calc(100vw - 2rem));
        }

        #formModal .modal-content,
        #formModal .modal-body {
            overflow: hidden;
        }

        .employee-type-form .form-control {
            border-radius: 8px;
        }

        .frmEmployeeType .form-actions {
            margin-top: 16px;
        }
    </style>
@stop

@section('js')
    <script>
        function mensajeError(err) {
            var response = err.responseJSON || {};
            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        var employeeTypesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.employeetypes.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'name' },
                { data: 'description', defaultContent: '' },
                { data: 'created_at' },
                { data: 'updated_at' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('employeetypes.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('employeetypes.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' +
                            data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('employeetypes.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('employeetypes.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' +
                            data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.employeetypes.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo Tipo de Personal');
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
                url: "{{ route('admin.employeetypes.edit', ['employeetype' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Tipo de Personal');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('submit', '#formModal .frmEmployeeType', function(e) {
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
                    employeeTypesTable.ajax.reload(null, false);
                    Swal.fire({
                        title: 'Proceso exitoso',
                        text: response.message || 'Operación realizada correctamente.',
                        icon: 'success'
                    });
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
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) { return; }

                $.ajax({
                    url: "{{ url('admin/employeetypes') }}/" + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        employeeTypesTable.ajax.reload(null, false);
                        Swal.fire({
                            title: 'Proceso exitoso',
                            text: response.message || 'Tipo de personal eliminado',
                            icon: 'success'
                        });
                    },
                    error: function(err) {
                        Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                    }
                });
            });
        });
    </script>
@stop