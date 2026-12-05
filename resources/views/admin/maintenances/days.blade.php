@extends('adminlte::page')

@section('title', $schedule->maintenance->name . ' - Días programados')

@section('content_header')
    @php
        $vLabel = trim(($schedule->vehicle->code ?? '') . ' - ' . ($schedule->vehicle->plate ?? $schedule->vehicle->name ?? 'Vehículo #' . $schedule->vehicle_id), ' -');
    @endphp
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent p-0 mb-2">
            <li class="breadcrumb-item"><a href="{{ route('admin.index') }}"><i class="fas fa-home"></i></a></li>
            <li class="breadcrumb-item">Gestión de vehículos</li>
            <li class="breadcrumb-item"><a href="{{ route('admin.maintenances.index') }}">Mantenimiento</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.maintenances.schedules.index', $schedule->maintenance_id) }}">{{ $schedule->maintenance->name }}</a></li>
            <li class="breadcrumb-item">{{ $schedule->day_name }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ $vLabel }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 font-weight-bold"><i class="far fa-calendar-check mr-2"></i>{{ $schedule->maintenance->name }} – Días programados</h1>
        <a href="{{ route('admin.maintenances.schedules.index', $schedule->maintenance_id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Volver a horarios
        </a>
    </div>
@stop

@section('content')
<div class="card shadow-sm">
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-bordered mb-0">
            <thead class="thead-light">
                <tr>
                    <th style="width: 140px;">Fecha</th>
                    <th>Observación</th>
                    <th class="text-center" style="width: 150px;">Imagen</th>
                    <th class="text-center" style="width: 150px;">Estado</th>
                    @can('maintenances.edit')<th class="text-center" style="width: 90px;">Editar</th>@endcan
                </tr>
            </thead>
            <tbody id="daysBody">
                @forelse($days as $d)
                    <tr>
                        <td class="align-middle font-weight-bold">{{ $d->scheduled_date->format('d/m/Y') }}</td>
                        <td class="align-middle">{{ $d->observation ?: 'Pendiente' }}</td>
                        <td class="align-middle text-center">
                            @if($d->image_path)
                                <a href="{{ asset($d->image_path) }}" target="_blank">
                                    <img src="{{ asset($d->image_path) }}" alt="Evidencia" class="img-thumbnail" style="max-height: 55px;">
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="align-middle text-center">
                            @if($d->status === 'REALIZADO')
                                <span class="badge bg-success text-white px-3 py-2">Realizado</span>
                            @elseif($d->status === 'NO_REALIZADO')
                                <span class="badge bg-danger text-white px-3 py-2">No realizado</span>
                            @else
                                <span class="badge bg-warning text-dark px-3 py-2">Pendiente</span>
                            @endif
                        </td>
                        @can('maintenances.edit')
                        <td class="align-middle text-center">
                            <button type="button" class="btn btn-info btn-sm btn-edit-day"
                                data-id="{{ $d->id }}"
                                data-date="{{ $d->scheduled_date->format('Y-m-d') }}"
                                data-observation="{{ $d->observation }}"
                                data-status="{{ $d->status }}">
                                <i class="bi bi-pencil-fill text-white"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ rsu_can('maintenances.edit') ? 5 : 4 }}" class="text-center text-muted py-4">No hay días generados para este horario.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Actualizar Día de Mantenimiento -->
<div class="modal fade" id="dayModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold">Actualizar día de mantenimiento</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="dayForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="day_id">
                <div class="modal-body">
                    <div id="dayErrors" class="alert alert-danger d-none"></div>

                    <div class="form-group">
                        <label for="day_date" class="font-weight-bold">Fecha</label>
                        <input type="date" class="form-control" id="day_date" readonly>
                    </div>

                    <div class="form-group">
                        <label for="observation" class="font-weight-bold">Observación</label>
                        <textarea class="form-control" id="observation" name="observation" rows="3" placeholder="Ingrese observación..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="image" class="form-label font-weight-bold">Imagen</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    </div>

                    <div class="mb-0">
                        <label for="status" class="form-label font-weight-bold">Estado</label>
                        <select class="form-select form-control" id="status" name="status" required>
                            <option value="PENDIENTE">Pendiente</option>
                            <option value="REALIZADO">Mantenimiento realizado</option>
                            <option value="NO_REALIZADO">No realizado</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Guardar cambios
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
    const csrfToken  = $('meta[name="csrf-token"]').attr('content');
    const daysUrl    = "{{ route('admin.maintenance-schedules.days.index', $schedule->id) }}";
    const updateBase = "{{ url('admin/maintenance-schedule-days') }}";

    function statusBadge(status) {
        if (status === 'REALIZADO') return '<span class="badge bg-success text-white px-3 py-2">Realizado</span>';
        if (status === 'NO_REALIZADO') return '<span class="badge bg-danger text-white px-3 py-2">No realizado</span>';
        return '<span class="badge bg-warning text-dark px-3 py-2">Pendiente</span>';
    }

    function loadDays() {
        $.get(daysUrl, function (res) {
            let html = '';
            res.data.forEach(d => {
                const imgHtml = d.image_url
                    ? `<a href="${d.image_url}" target="_blank"><img src="${d.image_url}" alt="Evidencia" class="img-thumbnail" style="max-height: 55px;"></a>`
                    : '<span class="text-muted">-</span>';

                html += `
                    <tr>
                        <td class="align-middle font-weight-bold">${d.scheduled_date_fmt}</td>
                        <td class="align-middle">${d.observation || 'Pendiente'}</td>
                        <td class="align-middle text-center">${imgHtml}</td>
                        <td class="align-middle text-center">${statusBadge(d.status)}</td>
                        <td class="align-middle text-center">
                            <button type="button" class="btn btn-info btn-sm btn-edit-day"
                                data-id="${d.id}" data-date="${d.scheduled_date}"
                                data-observation="${d.observation || ''}" data-status="${d.status}">
                                <i class="bi bi-pencil-fill text-white"></i>
                            </button>
                        </td>
                    </tr>`;
            });
            $('#daysBody').html(html);
        });
    }

    $(document).on('click', '.btn-edit-day', function () {
        $('#dayErrors').addClass('d-none').empty();
        $('#dayForm')[0].reset();
        $('#day_id').val($(this).data('id'));
        $('#day_date').val($(this).data('date'));
        $('#observation').val($(this).data('observation'));
        $('#status').val($(this).data('status'));
        $('#dayModal').modal('show');
    });

    $('#dayForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#day_id').val();
        const formData = new FormData(this);

        $.ajax({
            url: `${updateBase}/${id}`,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken },
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#dayModal').modal('hide');
                loadDays();
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Actualizado', res.message, 'success');
                } else {
                    alert(res.message);
                }
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Error al actualizar el día.';
                if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                $('#dayErrors').removeClass('d-none').html(msg);
            }
        });
    });
});
</script>
@stop