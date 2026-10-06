@extends('adminlte::page')

@section('title', 'Proyecto RSU - Contratos')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Contratos</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-file-earmark-plus-fill"></i> Nuevo Contrato
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Tipo de contrato</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Salario</th>
                        <th>Posición</th>
                        <th>Activo</th>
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
                    <h5 class="modal-title" id="formModalLabel">Contrato</h5>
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
        .contract-form .form-control, .contract-form .form-select {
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

        var contractsTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.contracts.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'dni' },
                { data: 'employee_name' },
                { 
                    data: 'type',
                    render: function(data) {
                        var color = data === 'Eventual' ? 'warning' : 'primary';
                        return '<span class="badge bg-' + color + '">' + escapeHtml(data) + '</span>';
                    }
                },
                { data: 'start_date' },
                { data: 'end_date' },
                { data: 'salary' },
                { data: 'position', defaultContent: '-' },
                { 
                    data: 'is_active',
                    render: function(data) {
                        var color = data ? 'success' : 'danger';
                        var texto = data ? 'Activo' : 'Inactivo';
                        return '<span class="badge bg-' + color + '">' + texto + '</span>';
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

        // Lógica para mostrar/ocultar fecha de finalización
        function toggleEndDateField() {
            var type = $('#contract_type').val();
            if (type === 'Eventual') {
                $('#end_date_wrapper').slideDown();
                $('#end_date').prop('required', true);
            } else {
                $('#end_date_wrapper').slideUp();
                $('#end_date').prop('required', false).val('');
            }
        }

        $(document).on('change', '#contract_type', toggleEndDateField);

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.contracts.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo Contrato');
                    $('#formModal .modal-body').html(response);
                    toggleEndDateField(); // Ejecutar al cargar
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
                url: "{{ route('admin.contracts.edit', ['contract' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Contrato');
                    $('#formModal .modal-body').html(response);
                    toggleEndDateField(); // Ejecutar al cargar
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('submit', '#formModal .frmContract', function(e) {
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
                    contractsTable.ajax.reload(null, false);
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
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/contracts') }}/" + id,
                        type: 'POST',
                        data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            contractsTable.ajax.reload(null, false);
                            Swal.fire('Proceso exitoso', response.message, 'success');
                        },
                        error: function(err) {
                            Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                        }
                    });
                }
            });
        });
    </script>
@stop