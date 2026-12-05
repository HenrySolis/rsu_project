@extends('adminlte::page')

@section('title', 'Mantenimientos programados')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent p-0 mb-2">
            <li class="breadcrumb-item"><a href="{{ route('admin.index') }}"><i class="fas fa-home"></i></a></li>
            <li class="breadcrumb-item">Gestión de vehículos</li>
            <li class="breadcrumb-item active" aria-current="page">Mantenimiento</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 font-weight-bold"><i class="bi bi-wrench-adjustable mr-2"></i>Mantenimientos programados</h1>
    </div>
@stop

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        @can('maintenances.create')
        <button type="button" class="btn btn-success font-weight-bold" id="btnNewMaintenance">
            <i class="fas fa-plus mr-1"></i> Nuevo mantenimiento
        </button>
        @endcan
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-bordered mb-0" id="maintenancesTable">
            <thead class="thead-light">
                <tr>
                    <th>Nombre</th>
                    <th>Fecha de inicio</th>
                    <th>Fecha de fin</th>
                    <th class="text-center">Horarios</th>
                    <th class="text-center" style="width: 220px;">Acciones</th>
                </tr>
            </thead>
            <tbody id="maintenancesBody">
                @forelse($maintenances as $m)
                    <tr>
                        <td class="align-middle font-weight-bold">{{ $m->name }}</td>
                        <td class="align-middle">{{ $m->start_date->format('d/m/Y') }}</td>
                        <td class="align-middle">{{ $m->end_date->format('d/m/Y') }}</td>
                        <td class="align-middle text-center">
                            <span class="badge bg-info text-dark px-2 py-1">{{ $m->schedules_count }} horarios</span>
                        </td>
                        <td class="align-middle text-center">
                            <a href="{{ route('admin.maintenances.schedules.index', $m->id) }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-calendar3 mr-1"></i> Ver horarios
                            </a>
                            @can('maintenances.edit')
                            <button type="button" class="btn btn-info btn-sm btn-edit"
                                data-id="{{ $m->id }}"
                                data-name="{{ $m->name }}"
                                data-start="{{ $m->start_date->format('Y-m-d') }}"
                                data-end="{{ $m->end_date->format('Y-m-d') }}">
                                <i class="bi bi-pencil-fill text-white"></i>
                            </button>
                            @endcan
                            @can('maintenances.delete')
                            <button type="button" class="btn btn-danger btn-sm btn-delete" data-id="{{ $m->id }}" data-name="{{ $m->name }}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No hay mantenimientos programados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Registrar / Editar Mantenimiento -->
<div class="modal fade" id="maintenanceModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="maintenanceModalTitle">Registrar mantenimiento</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="maintenanceForm">
                @csrf
                <input type="hidden" id="maintenance_id">
                <div class="modal-body">
                    <div id="maintenanceErrors" class="alert alert-danger d-none"></div>

                    <div class="form-group">
                        <label for="name" class="font-weight-bold">Nombre</label>
                        <input type="text" class="form-control" id="name" name="name" placeholder="Ej. MANT. DICIEMBRE 2026" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="start_date" class="font-weight-bold">Fecha de inicio</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" min="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="end_date" class="font-weight-bold">Fecha de fin</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" min="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success font-weight-bold" id="btnSaveMaintenance">
                        <i class="bi bi-plus-lg mr-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(function () {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    const indexUrl  = "{{ route('admin.maintenances.index') }}";

    $('#start_date').on('change', function () {
        $('#end_date').attr('min', $(this).val());
    });

    function loadMaintenances() {
        $.get(indexUrl, function (res) {
            let html = '';
            if (!res.data || res.data.length === 0) {
                html = '<tr><td colspan="5" class="text-center text-muted py-4">No hay mantenimientos programados.</td></tr>';
            } else {
                res.data.forEach(m => {
                    html += `
                        <tr>
                            <td class="align-middle font-weight-bold">${m.name}</td>
                            <td class="align-middle">${m.start_date_fmt}</td>
                            <td class="align-middle">${m.end_date_fmt}</td>
                            <td class="align-middle text-center">
                                <span class="badge bg-info text-dark px-2 py-1">${m.schedules_count ?? 0} horarios</span>
                            </td>
                            <td class="align-middle text-center">
                                <a href="${m.schedules_url}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-calendar3 mr-1"></i> Ver horarios
                                </a>
                                <button type="button" class="btn btn-info btn-sm btn-edit"
                                    data-id="${m.id}" data-name="${m.name}" data-start="${m.start_date}" data-end="${m.end_date}">
                                    <i class="bi bi-pencil-fill text-white"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm btn-delete" data-id="${m.id}" data-name="${m.name}">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </td>
                        </tr>`;
                });
            }
            $('#maintenancesBody').html(html);
        });
    }

    $('#btnNewMaintenance').on('click', function () {
        $('#maintenanceForm')[0].reset();
        $('#maintenance_id').val('');
        $('#maintenanceErrors').addClass('d-none').empty();
        $('#maintenanceModalTitle').text('Registrar mantenimiento');
        $('#maintenanceModal').modal('show');
    });

    $(document).on('click', '.btn-edit', function () {
        $('#maintenanceErrors').addClass('d-none').empty();
        $('#maintenance_id').val($(this).data('id'));
        $('#name').val($(this).data('name'));
        $('#start_date').val($(this).data('start'));
        $('#end_date').val($(this).data('end'));
        $('#maintenanceModalTitle').text('Editar mantenimiento');
        $('#maintenanceModal').modal('show');
    });

    $('#maintenanceForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#maintenance_id').val();
        const url = id ? `${indexUrl}/${id}` : indexUrl;
        const method = id ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: method,
            headers: { 'X-CSRF-TOKEN': csrfToken },
            data: {
                name: $('#name').val(),
                start_date: $('#start_date').val(),
                end_date: $('#end_date').val(),
            },
            success: function (res) {
                $('#maintenanceModal').modal('hide');
                loadMaintenances();
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Éxito', res.message, 'success');
                } else {
                    alert(res.message);
                }
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Error al guardar.';
                if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                $('#maintenanceErrors').removeClass('d-none').html(msg);
            }
        });
    });

    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');

        const doDelete = () => {
            $.ajax({
                url: `${indexUrl}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    loadMaintenances();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Eliminado', res.message, 'success');
                    } else {
                        alert(res.message);
                    }
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'No se pudo eliminar.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Validación', msg, 'warning');
                    } else {
                        alert(msg);
                    }
                }
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '¿Eliminar mantenimiento?',
                text: `Se eliminará "${name}".`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(result => { if (result.isConfirmed) doDelete(); });
        } else if (confirm(`¿Eliminar "${name}"?`)) {
            doDelete();
        }
    });
});
</script>
@stop