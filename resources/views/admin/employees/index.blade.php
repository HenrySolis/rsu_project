@extends('adminlte::page')

@section('title', 'Proyecto RSU - Personal')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50">
                <h4>Personal</h4>
            </div>
            <div class="w-50 d-flex justify-content-end">
                @can('employees.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-person-plus-fill"></i> Nuevo Personal
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>DNI</th>
                        <th>Nombres y Apellidos</th>
                        <th>Email</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th width="20">Baja</th>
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
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Personal</h5>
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
        #formModal .modal-content,
        #formModal .modal-body {
            overflow-x: hidden;
        }

        .employee-form .form-control {
            border-radius: 8px;
        }

        .employee-preview {
            height: 100%;
            min-height: 240px;
            padding: 16px;
            border: 1px solid #e6e8ee;
            border-radius: 14px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .employee-preview-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .employee-preview-frame {
            width: 100%;
            height: 168px;
            padding: 12px;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .employee-preview.has-photo .employee-preview-frame {
            border-style: solid;
            border-color: #e2e8f0;
        }

        .frmEmployee .form-actions {
            margin-top: 16px;
            border-top: 1px solid #eee;
            padding-top: 15px;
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
                var errors = Object.values(response.errors).flat();
                var html = '<ul class="text-start mb-0">';
                errors.forEach(function(error) {
                    html += '<li>' + error + '</li>';
                });
                html += '</ul>';
                return html;
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        var employeesTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.employees.index') }}",
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                {
                    data: 'photo',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        return '<img src="' + escapeHtml(data) + '" alt="Foto" style="width:40px;height:40px;object-fit:cover;border-radius:50%;">';
                    }
                },
                { data: 'dni' },
                { data: 'full_name' },
                { data: 'email' },
                { data: 'type', defaultContent: '<span class="badge bg-secondary">No asignado</span>' },
                { 
                    data: 'status',
                    render: function(data) {
                        var color = data === 'Activo' ? 'success' : 'danger';
                        return '<span class="badge bg-' + color + '">' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: 'status',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('employees.edit'),
                    render: function(data, type, row) {
                        if (typeof rsuCan !== 'function' || !rsuCan('employees.edit')) return '';
                        if (data === 'Activo') {
                            return '<button type="button" class="btn btn-sm btn-warning btnBaja" data-id="' + row.id + '" title="Dar de baja"><i class="bi bi-person-down"></i></button>';
                        } else {
                            // Botón gris inhabilitado
                            return '<button type="button" class="btn btn-sm btn-secondary" disabled title="Ya está inactivo"><i class="bi bi-person-down"></i></button>';
                        }
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('employees.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('employees.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('employees.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('employees.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.employees.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Nuevo Personal');
                    $('#formModal .modal-body').html(response);
                    toggleLicenseField(false);
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', html: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('admin.employees.edit', ['employee' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Personal');
                    $('#formModal .modal-body').html(response);
                    toggleLicenseField(false);
                    $('#formModal').modal('show');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', html: mensajeError(err), icon: 'error' });
                }
            });
        });

        // Lógica para la vista previa de la foto
        $(document).on('change', '#photo', function() {
            var file = this.files && this.files[0];
            var $preview = $(this).closest('.employee-form').find('.employee-preview');

            if (!file) { return; }

            $('#photoFileName').text(file.name);
            $preview.addClass('has-photo');

            var reader = new FileReader();
            reader.onload = function(e) {
                $('#photoPreview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        });

        // Enviar formulario por AJAX
        $(document).on('submit', '#formModal .frmEmployee', function(e) {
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
                    employeesTable.ajax.reload(null, false);
                    Swal.fire({
                        title: 'Proceso exitoso',
                        text: response.message || 'Operación realizada correctamente.',
                        icon: 'success'
                    });
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', html: mensajeError(err), icon: 'error' });
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        // Lógica para mostrar la licencia
        function toggleLicenseField(animate = true) {
            var $wrapper = $('#license_wrapper');
            var selectedText = $('#employee_type_id option:selected').text().toLowerCase();
            if (selectedText.includes('conductor')) {
                animate ? $wrapper.slideDown() : $wrapper.show();
            } else {
                animate ? $wrapper.slideUp() : $wrapper.hide();
                if (animate) {
                    $('#license').val('');
                }
            }
        }

        $(document).on('change', '#employee_type_id', function() {
            toggleLicenseField(true);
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
                    url: "{{ url('admin/employees') }}/" + id,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        employeesTable.ajax.reload(null, false);
                        Swal.fire({
                            title: 'Proceso exitoso',
                            text: response.message || 'Personal eliminado',
                            icon: 'success'
                        });
                    },
                    error: function(err) {
                        Swal.fire({ title: 'Ocurrió un error', html: mensajeError(err), icon: 'error' });
                    }
                });
            });
        });

        $(document).on('click', '.btnBaja', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Dar de baja?',
                text: 'El personal pasará a estado Inactivo.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#f0ad4e',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, dar de baja'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/employees') }}/" + id + "/status",
                        type: 'POST',
                        data: { _method: 'PATCH', _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            employeesTable.ajax.reload(null, false);
                            Swal.fire('Proceso exitoso', response.message, 'success');
                        }
                    });
                }
            });
        });

        // Lógica para mantener presionado y revelar contraseña
        $(document).on('mousedown touchstart', '#btnTogglePassword', function(e) {
            e.preventDefault();
            $('#password_input').attr('type', 'text');
            $(this).find('i').removeClass('bi-eye-fill').addClass('bi-eye-slash-fill');
        }).on('mouseup mouseleave touchend', '#btnTogglePassword', function(e) {
            e.preventDefault();
            $('#password_input').attr('type', 'password');
            $(this).find('i').removeClass('bi-eye-slash-fill').addClass('bi-eye-fill');
        });
    </script>
@stop