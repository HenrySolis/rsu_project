@extends('adminlte::page')

@section('title', 'Proyecto RSU - Vacaciones')

@section('content')
    <div class="card">
        <div class="card-header d-flex">
            <div class="w-50"><h4><i class="bi bi-airplane"></i> Lista de Vacaciones</h4></div>
            <div class="w-50 d-flex justify-content-end">
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-plus-circle-fill"></i> Nueva Solicitud
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha solicitud</th>
                        <th>Fecha de inicio</th>
                        <th>Fecha de término</th>
                        <th>Días</th>
                        <th>Estado</th>
                        <th>Días disp.</th>
                        <th>Notas</th>
                        <th width="130">Acciones</th>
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

@section('js')
    <script>
        function escapeHtml(v) { return $('<div>').text(v ?? '').html(); }
        function mensajeError(err) {
            var r = err.responseJSON || {};
            if (r.errors) { return Object.values(r.errors).flat().join('\n'); }
            return r.message || 'Ocurrió un error inesperado.';
        }
        function showError(err) { Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' }); }

        var badges = { 'Pendiente': 'warning text-dark', 'Aprobada': 'success', 'Rechazada': 'danger' };

        var table = $('#DataTable').DataTable({
            ajax: { url: "{{ route('admin.vacations.index') }}", dataSrc: 'data' },
            processing: true,
            order: [],
            language: { url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json" },
            columns: [
                { data: 'dni' },
                { data: 'employee_name' },
                { data: 'request_date' },
                { data: 'start_date' },
                { data: 'end_date' },
                { data: 'days', render: function (d) { return '<span class="badge bg-info">' + d + '</span>'; } },
                { data: 'status', render: function (d) { return '<span class="badge bg-' + (badges[d] || 'secondary') + '">' + escapeHtml(d) + '</span>'; } },
                { data: 'available', render: function (d) { return '<span class="badge bg-primary">' + d + '</span>'; } },
                { data: 'notes', render: function (d) { return escapeHtml(d); } },
                {
                    data: 'id', orderable: false, searchable: false,
                    render: function (id, t, row) {
                        if (row.status === 'Pendiente') {
                            return '<button class="btn btn-sm btn-success btnAprobar" data-id="' + id + '" title="Aprobar"><i class="bi bi-check-lg"></i></button> ' +
                                '<button class="btn btn-sm btn-warning btnRechazar" data-id="' + id + '" title="Rechazar"><i class="bi bi-x-lg"></i></button> ' +
                                '<button class="btn btn-sm btn-primary btnEditar" data-id="' + id + '" title="Editar"><i class="bi bi-pencil-square"></i></button> ' +
                                '<button class="btn btn-sm btn-danger btnEliminar" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash3-fill"></i></button>';
                        }
                        if (row.status === 'Rechazada') {
                            return '<button class="btn btn-sm btn-danger btnEliminar" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash3-fill"></i></button>';
                        }
                        return '<button class="btn btn-sm btn-secondary" disabled title="Solicitud aprobada"><i class="bi bi-lock-fill"></i></button>';
                    }
                }
            ]
        });

        function openForm(url, title) {
            $.get(url).done(function (html) {
                $('#formModalLabel').text(title);
                $('#formModal .modal-body').html(html);
                $('#formModal').modal('show');
            }).fail(showError);
        }

        $('#btnNuevo').on('click', function () { openForm("{{ route('admin.vacations.create') }}", 'Nueva Solicitud de Vacaciones'); });
        $(document).on('click', '.btnEditar', function () {
            openForm("{{ route('admin.vacations.edit', ['vacation' => ':id']) }}".replace(':id', $(this).data('id')), 'Editar Solicitud de Vacaciones');
        });

        // Fecha de fin calculada = inicio + días - 1
        function calcEnd() {
            var s = $('#vac_start').val(), d = parseInt($('#vac_days').val(), 10);
            if (!s || !d || d < 1) { $('#vac_end').val(''); return; }
            var dt = new Date(s + 'T00:00:00');
            dt.setDate(dt.getDate() + d - 1);
            $('#vac_end').val(dt.toISOString().slice(0, 10));
        }
        $(document).on('input change', '#vac_start, #vac_days', calcEnd);
        $('#formModal').on('shown.bs.modal', calcEnd);

        $(document).on('submit', '#formModal .frmVacation', function (e) {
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

        function confirmAction(opts, request) {
            Swal.fire(Object.assign({ icon: 'question', showCancelButton: true, cancelButtonText: 'Cancelar' }, opts))
                .then(function (res) { if (res.isConfirmed) { request(); } });
        }
        function send(url, method) {
            $.ajax({
                url: url, type: 'POST', data: { _method: method, _token: '{{ csrf_token() }}' },
                success: function (r) { table.ajax.reload(null, false); Swal.fire('Proceso exitoso', r.message, 'success'); },
                error: showError
            });
        }
        var base = "{{ url('admin/vacations') }}/";

        $(document).on('click', '.btnAprobar', function () {
            var id = $(this).data('id');
            confirmAction({ title: '¿Aprobar solicitud?', text: 'Los días solicitados se restarán de los días disponibles del año.', confirmButtonText: 'Sí, aprobar', confirmButtonColor: '#198754' },
                function () { send(base + id + '/approve', 'PATCH'); });
        });
        $(document).on('click', '.btnRechazar', function () {
            var id = $(this).data('id');
            confirmAction({ title: '¿Rechazar solicitud?', text: 'No se descontarán días de las vacaciones disponibles.', confirmButtonText: 'Sí, rechazar', confirmButtonColor: '#f0ad4e' },
                function () { send(base + id + '/reject', 'PATCH'); });
        });
        $(document).on('click', '.btnEliminar', function () {
            var id = $(this).data('id');
            confirmAction({ title: '¿Está seguro de eliminar?', text: 'La solicitud desaparecerá del listado.', icon: 'warning', confirmButtonText: 'Sí, eliminar', confirmButtonColor: '#d33' },
                function () { send(base + id, 'DELETE'); });
        });
    </script>
@stop
