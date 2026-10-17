@extends('adminlte::page')

@section('title', 'Proyecto RSU - Turnos')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50"><h4><i class="bi bi-clock-history"></i> Lista de Turnos</h4></div>
            <div class="w-50 d-flex justify-content-end">
                <button type="button" class="btn btn-info text-white" id="btnNuevo"><i class="bi bi-plus-circle-fill"></i> Nuevo Turno</button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Hora de entrada</th>
                        <th>Hora de salida</th>
                        <th>Fecha creación</th>
                        <th>Fecha actualización</th>
                        <th width="20">Editar</th>
                        <th width="20">Eliminar</th>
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

@section('js')
    <script>
        function escapeHtml(v) { return $('<div>').text(v ?? '').html(); }
        function mensajeError(err) {
            var r = err.responseJSON || {};
            if (r.errors) { return Object.values(r.errors).flat().join('\n'); }
            return r.message || 'Ocurrió un error inesperado.';
        }
        function showError(err) { Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' }); }

        var table = $('#DataTable').DataTable({
            ajax: { url: "{{ route('admin.shifts.index') }}", dataSrc: 'data' },
            processing: true,
            language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
            columns: [
                { data: 'name', render: function (d) { return '<strong>' + escapeHtml(d) + '</strong>'; } },
                { data: 'description', render: function (d) { return escapeHtml(d); } },
                { data: 'start_time', render: function (d) { return '<span class="badge bg-success">' + d + '</span>'; } },
                { data: 'end_time', render: function (d) { return '<span class="badge bg-danger">' + d + '</span>'; } },
                { data: 'created_at' },
                { data: 'updated_at' },
                { data: 'id', orderable: false, searchable: false, render: function (id) { return '<button class="btn btn-sm btn-warning btnEditar" data-id="' + id + '"><i class="bi bi-pencil-square"></i></button>'; } },
                { data: 'id', orderable: false, searchable: false, render: function (id) { return '<button class="btn btn-sm btn-danger btnEliminar" data-id="' + id + '"><i class="bi bi-trash3-fill"></i></button>'; } }
            ]
        });

        function openForm(url, title) {
            $.get(url).done(function (html) {
                $('#formModalLabel').text(title);
                $('#formModal .modal-body').html(html);
                $('#formModal').modal('show');
            }).fail(showError);
        }
        $('#btnNuevo').on('click', function () { openForm("{{ route('admin.shifts.create') }}", 'Nuevo Turno'); });
        $(document).on('click', '.btnEditar', function () {
            openForm("{{ route('admin.shifts.edit', ['shift' => ':id']) }}".replace(':id', $(this).data('id')), 'Editar Turno');
        });

        $(document).on('submit', '#formModal .frmShift', function (e) {
            e.preventDefault();
            var form = this, $btn = $(form).find('[type="submit"]').prop('disabled', true);
            $.ajax({
                url: $(form).attr('action'), type: 'POST', data: new FormData(form),
                processData: false, contentType: false, headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (r) {
                    $('#formModal').modal('hide');
                    table.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', r.message, 'success');
                },
                error: showError,
                complete: function () { $btn.prop('disabled', false); }
            });
        });

        $(document).on('click', '.btnEliminar', function () {
            var id = $(this).data('id');
            Swal.fire({ title: '¿Está seguro de eliminar?', text: 'Esta acción no se puede revertir.', icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#d33', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar' })
            .then(function (res) {
                if (!res.isConfirmed) { return; }
                $.ajax({
                    url: "{{ url('admin/shifts') }}/" + id, type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                    success: function (r) { table.ajax.reload(null, false); Swal.fire('Proceso exitoso', r.message, 'success'); },
                    error: showError
                });
            });
        });
    </script>
@stop
