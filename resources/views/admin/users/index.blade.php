@extends('adminlte::page')

@section('title', 'Lista de Usuarios')

@section('content_header')
    <h1><i class="bi bi-people-fill"></i> Lista de Usuarios</h1>
@stop

@section('content')
    <div class="card shadow-sm">
        <div class="card-header text-end">
            @can('users.create')
            <button class="btn btn-primary" id="btnNuevo" data-bs-toggle="modal" data-bs-target="#modalUsuario">
                <i class="bi bi-person-plus-fill"></i> Nuevo Usuario
            </button>
            @endcan
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover w-100" id="tablaUsuarios">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nombre</th>
                        <th>Apellidos</th>
                        <th>DNI</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Tipo usuario</th>
                        <th>Estado</th>
                        <th>Actualización</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Registro / Edición -->
    <div class="modal fade" id="modalUsuario" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formUsuario" enctype="multipart/form-data" onsubmit="return false;">
                    @csrf
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="modalTitle"><i class="bi bi-person-plus-fill"></i> Nuevo Usuario</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Apellidos <span class="text-danger">*</span></label>
                                <input type="text" name="surnames" id="surnames" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>DNI <span class="text-danger">*</span></label>
                                <input type="text" name="dni" id="dni" class="form-control" maxlength="15" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Fecha de Nacimiento</label>
                                <input type="date" name="birth_date" id="birth_date" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Teléfono</label>
                                <input type="text" name="phone" id="phone" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Dirección</label>
                                <input type="text" name="address" id="address" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Tipo de Usuario (Rol) <span class="text-danger">*</span></label>
                                <select name="role" id="role" class="form-select form-control" required>
                                    <option value="">Seleccionar tipo</option>
                                    @foreach($roles as $rol)
                                        <option value="{{ $rol->name }}">{{ $rol->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Contraseña <span class="text-danger" id="reqPass">*</span></label>
                                <input type="password" name="password" id="password" class="form-control" required>
                                <small class="text-muted" id="passHelp"></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Estado <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-select form-control" required>
                                    <option value="1">Activo</option>
                                    <option value="0">Inactivo</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3 text-center">
                            <label>Foto de Perfil</label>
                            <input type="file" name="photo" id="photo" class="form-control mb-2" accept="image/*">
                            <i class="bi bi-cloud-arrow-up fs-1 text-secondary"></i>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="btnGuardar">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        var modalUsuario = document.getElementById('modalUsuario');
        var modalUsuarioInstance = bootstrap.Modal.getOrCreateInstance(modalUsuario);
        var camposRequeridosAlta = ['name', 'surnames', 'dni', 'email', 'password'];

        function setModoFormulario(modo) {
            var esEdicion = modo === 'edit';
            camposRequeridosAlta.forEach(function (id) {
                if (id === 'password' && esEdicion) {
                    return;
                }
                $('#' + id).prop('required', !esEdicion);
            });
        }

        var table = $('#tablaUsuarios').DataTable({
            ajax: { url: "{{ route('admin.users.data') }}", dataSrc: 'data' },
            language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
            columns: [
                { data: 'profile_photo_url', render: function(data) {
                    return `<img src="${data}" width="40" height="40" class="rounded-circle" style="object-fit:cover;">`;
                }},
                { data: 'name' },
                { data: 'surnames', defaultContent: 'N/A' },
                { data: 'dni', defaultContent: 'N/A' },
                { data: 'email' },
                { data: 'phone', defaultContent: 'N/A' },
                { data: 'role', render: function(data) {
                    return data ? `<span class="text-success fw-bold">${data}</span>` : 'N/A';
                }},
                { data: 'status', render: function(data) {
                    return data === 1 || data === true ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-danger">Inactivo</span>';
                }},
                { data: 'updated_at', render: function(data) {
                    return new Date(data).toLocaleString();
                }},
                { data: 'id', orderable: false, render: function(data) {
                    var html = '';
                    if (typeof rsuCan === 'function' && rsuCan('users.manage')) {
                        html += `<a href="/admin/users/${data}/permissions" class="btn btn-sm btn-primary" title="Permisos"><i class="bi bi-key-fill"></i></a> `;
                    }
                    if (typeof rsuCan === 'function' && rsuCan('users.edit')) {
                        html += `<button type="button" class="btn btn-sm btn-warning btnEditar" data-id="${data}" title="Editar"><i class="bi bi-pencil-square"></i></button> `;
                    }
                    if (typeof rsuCan === 'function' && rsuCan('users.delete')) {
                        html += `<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="${data}" title="Eliminar"><i class="bi bi-trash3-fill"></i></button>`;
                    }
                    return html || '<span class="text-muted small">—</span>';
                }}
            ]
        });

        $('#btnNuevo').click(function() {
            $('#formUsuario')[0].reset();
            $('#modalTitle').html('<i class="bi bi-person-plus-fill"></i> Nuevo Usuario');
            $('#formUsuario').attr('action', "{{ route('admin.users.store') }}");
            $('#formUsuario').removeData('edit-id snapshot');
            setModoFormulario('create');
            $('#reqPass').show();
            $('#password').prop('required', true);
            $('#passHelp').text('');
        });

        $(document).on('click', '.btnEditar', function() {
            let id = $(this).data('id');
            let btn = $(this);
            btn.prop('disabled', true);
            $.get(`/admin/users/${id}/edit`, function(response) {
                $('#formUsuario')[0].reset();
                $('#modalTitle').html('<i class="bi bi-pencil-square"></i> Editar Usuario');
                $('#formUsuario').attr('action', `/admin/users/${id}`);
                $('#formUsuario').data('edit-id', id);
                $('#formUsuario').data('snapshot', response.user);

                $('#name').val(response.user.name);
                $('#surnames').val(response.user.surnames);
                $('#dni').val(response.user.dni);
                $('#birth_date').val(response.user.birth_date || '');
                $('#email').val(response.user.email);
                $('#phone').val(response.user.phone);
                $('#address').val(response.user.address);
                $('#role').val(response.role);
                $('#status').val(response.user.status == true ? 1 : 0);

                setModoFormulario('edit');
                $('#reqPass').hide();
                $('#password').prop('required', false).val('');
                $('#passHelp').text('Deje en blanco para mantener la contraseña actual.');
                modalUsuarioInstance.show();
            }).fail(function () {
                Swal.fire('Error', 'No se pudo cargar el usuario.', 'error');
            }).always(function () {
                btn.prop('disabled', false);
            });
        });

        $('#btnGuardar').click(function(e) {
            let form = $('#formUsuario')[0];
            let esEdicion = !!$('#formUsuario').data('edit-id');
            let formData = new FormData(form);

            if (esEdicion) {
                let snap = $('#formUsuario').data('snapshot') || {};
                ['name', 'surnames', 'dni', 'email', 'phone', 'address', 'birth_date'].forEach(function (key) {
                    if (!formData.get(key) && snap[key]) {
                        formData.set(key, snap[key]);
                    }
                });
            }

            if (!form.reportValidity()) return;

            let btn = $(this);
            btn.prop('disabled', true).text('Guardando...');

            let actionUrl = $('#formUsuario').attr('action');

            // QUITAMOS el append de _method para que viaje limpio por POST a la ruta correspondiente

            $.ajax({
                url: actionUrl,
                type: 'POST',
                data: formData,
                processData: false, 
                contentType: false,
                headers: { 'Accept': 'application/json' },
                success: function(res) {
                    let modalElement = document.getElementById('modalUsuario');
                    let modalInstance = bootstrap.Modal.getInstance(modalElement);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                    
                    table.ajax.reload(null, false);
                    Swal.fire('¡Éxito!', res.message, 'success');
                },
                error: function(err) {
                    let msgs = err.responseJSON && err.responseJSON.errors
                        ? Object.values(err.responseJSON.errors).flat().join('<br>')
                        : (err.responseJSON && err.responseJSON.message ? err.responseJSON.message : 'Ocurrió un error.');
                    Swal.fire({ title: 'Error', html: msgs, icon: 'error' });
                },
                complete: function() { btn.prop('disabled', false).text('Guardar'); }
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: '¿Eliminar usuario?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Eliminar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/users/${id}`, type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            table.ajax.reload(null, false);
                            Swal.fire('Eliminado', response.message, 'success');
                        },
                        error: function(err) {
                            let msg = err.responseJSON && err.responseJSON.message ? err.responseJSON.message : 'No se pudo eliminar el usuario.';
                            Swal.fire('Error', msg, 'error');
                        }
                    });
                }
            });
        });
    });
</script>
@stop