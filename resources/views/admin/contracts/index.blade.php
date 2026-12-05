@extends('adminlte::page')

@section('title', 'Proyecto RSU - Contratos')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Contratos</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                @can('contracts.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-file-earmark-plus-fill"></i> Nuevo Contrato
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css">
    <style>
        .contract-form .form-control, .contract-form .form-select {
            border-radius: 8px;
        }

        .contract-form .select2-container .select2-selection--single {
            height: 38px;
            border-color: #ced4da;
            border-radius: 8px;
        }

        .contract-form .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .contract-form .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    <script src="{{ asset('js/employee-select2.js') }}?v={{ filemtime(public_path('js/employee-select2.js')) }}"></script>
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
                    visible: typeof rsuCan === 'function' && rsuCan('contracts.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('contracts.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('contracts.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('contracts.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        function syncEndDateMin(clearIfBefore = false) {
            var startDate = $('#start_date').val();
            var $endDate = $('#end_date');

            if (startDate) {
                $endDate.attr('min', startDate);
                if (clearIfBefore && $endDate.val() && $endDate.val() < startDate) {
                    $endDate.val('');
                }
            } else {
                $endDate.removeAttr('min');
            }
        }

        function getContractToday() {
            var serverToday = $('#formModal .contract-form').data('today');
            if (serverToday) {
                return String(serverToday);
            }
            var now = new Date();
            var year = now.getFullYear();
            var month = String(now.getMonth() + 1).padStart(2, '0');
            var day = String(now.getDate()).padStart(2, '0');
            return year + '-' + month + '-' + day;
        }

        function isExpiredActiveEventual() {
            var type = $('#contract_type').val();
            var endDate = $('#end_date').val();
            var isActive = $('#is_active').is(':checked');

            return type === 'Eventual' && Boolean(endDate) && isActive && endDate < getContractToday();
        }

        function syncExpiredActiveWarning() {
            var $warning = $('#expired_active_warning');
            if ($warning.length) {
                $warning.toggleClass('d-none', !isExpiredActiveEventual());
            }
        }

        // Lógica para mostrar/ocultar fecha de finalización
        function toggleEndDateField() {
            var type = $('#contract_type').val();
            if (type === 'Eventual') {
                $('#end_date_wrapper').slideDown();
                $('#end_date').prop('required', true);
                syncEndDateMin(false);
            } else {
                $('#end_date_wrapper').slideUp();
                $('#end_date').prop('required', false).val('');
            }
            syncExpiredActiveWarning();
        }

        $(document).on('change', '#contract_type', toggleEndDateField);
        $(document).on('change', '#start_date', function() {
            syncEndDateMin(true);
            syncExpiredActiveWarning();
        });
        $(document).on('change', '#end_date, #is_active', syncExpiredActiveWarning);

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.contracts.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo Contrato');
                    $('#formModal .modal-body').html(response);
                    toggleEndDateField(); // Ejecutar al cargar
                    syncEndDateMin(false);
                    syncExpiredActiveWarning();
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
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
                    syncEndDateMin(false);
                    syncExpiredActiveWarning();
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $('#formModal').on('hidden.bs.modal', function() {
            if (typeof window.destroyRsuEmployeeSelect === 'function') {
                window.destroyRsuEmployeeSelect($(this));
            }
        });

        $(document).on('submit', '#formModal .frmContract', function(e) {
            e.preventDefault();
            if (isExpiredActiveEventual()) {
                syncExpiredActiveWarning();
                Swal.fire({
                    title: 'Validación',
                    text: 'Un contrato eventual con fecha de finalización ya pasada no puede guardarse como activo. Desactiva el contrato si deseas registrarlo como histórico.',
                    icon: 'warning'
                });
                return;
            }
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