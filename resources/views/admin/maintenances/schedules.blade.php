@extends('adminlte::page')

@section('title', $maintenance->name . ' - Horarios')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent p-0 mb-2">
            <li class="breadcrumb-item"><a href="{{ route('admin.index') }}"><i class="fas fa-home"></i></a></li>
            <li class="breadcrumb-item">Gestión de vehículos</li>
            <li class="breadcrumb-item"><a href="{{ route('admin.maintenances.index') }}">Mantenimiento</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $maintenance->name }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 font-weight-bold"><i class="far fa-calendar-alt mr-2"></i>{{ $maintenance->name }} / Horarios</h1>
        <a href="{{ route('admin.maintenances.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Volver
        </a>
    </div>
@stop

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        @can('maintenances.create')
        <button type="button" class="btn btn-success font-weight-bold" id="btnNewSchedule">
            <i class="fas fa-plus mr-1"></i> Agregar horario
        </button>
        @endcan
        <span class="text-muted small">
            Periodo: <strong>{{ $maintenance->start_date->format('d/m/Y') }}</strong> al <strong>{{ $maintenance->end_date->format('d/m/Y') }}</strong>
        </span>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-bordered mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Día</th>
                    <th>Vehículo</th>
                    <th>Responsable</th>
                    <th>Tipo</th>
                    <th>Hora de inicio</th>
                    <th>Hora de fin</th>
                    <th class="text-center" style="width: 90px;">Ver días</th>
                    @can('maintenances.edit')<th class="text-center" style="width: 80px;">Editar</th>@endcan
                    @can('maintenances.delete')<th class="text-center" style="width: 80px;">Eliminar</th>@endcan
                </tr>
            </thead>
            <tbody id="schedulesBody">
                @forelse($schedules as $s)
                    @php
                        $vLabel = trim(($s->vehicle->code ?? '') . ' - ' . ($s->vehicle->plate ?? $s->vehicle->name ?? 'Vehículo #' . $s->vehicle_id), ' -');
                        $eName = trim(($s->employee->names ?? '') . ' ' . ($s->employee->last_names ?? ''));
                    @endphp
                    <tr>
                        <td class="align-middle font-weight-bold">{{ $s->day_name }}</td>
                        <td class="align-middle">{{ $vLabel }}</td>
                        <td class="align-middle">{{ $eName }}</td>
                        <td class="align-middle">{{ $s->type_label }}</td>
                        <td class="align-middle">{{ \Carbon\Carbon::parse($s->start_time)->format('h:i a') }}</td>
                        <td class="align-middle">{{ \Carbon\Carbon::parse($s->end_time)->format('h:i a') }}</td>
                        <td class="align-middle text-center">
                            <a href="{{ route('admin.maintenance-schedules.days.index', $s->id) }}" class="btn btn-primary btn-sm" title="Ver días ({{ $s->days_count }})">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                        @can('maintenances.edit')
                        <td class="align-middle text-center">
                            <button type="button" class="btn btn-info btn-sm btn-edit-schedule"
                                data-id="{{ $s->id }}"
                                data-vehicle="{{ $s->vehicle_id }}"
                                data-type="{{ $s->maintenance_type }}"
                                data-day="{{ $s->day_of_week }}"
                                data-start="{{ \Carbon\Carbon::parse($s->start_time)->format('H:i') }}"
                                data-end="{{ \Carbon\Carbon::parse($s->end_time)->format('H:i') }}"
                                data-employee="{{ $s->employee_id }}">
                                <i class="bi bi-pencil-fill text-white"></i>
                            </button>
                        </td>
                        @endcan
                        @can('maintenances.delete')
                        <td class="align-middle text-center">
                            <button type="button" class="btn btn-danger btn-sm btn-delete-schedule"
                                data-id="{{ $s->id }}"
                                data-label="{{ $s->day_name }} - {{ $vLabel }}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 7 + (rsu_can('maintenances.edit') ? 1 : 0) + (rsu_can('maintenances.delete') ? 1 : 0) }}" class="text-center text-muted py-4">No hay horarios registrados para este mantenimiento.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Registrar / Editar Horario -->
<div class="modal fade" id="scheduleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="scheduleModalTitle">Registrar horario</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="scheduleForm">
                @csrf
                <input type="hidden" id="schedule_id">
                <div class="modal-body">
                    <div id="scheduleErrors" class="alert alert-danger d-none"></div>

                    <div class="form-group">
                        <label for="vehicle_id" class="font-weight-bold">Vehículo</label>
                        <select class="form-control" id="vehicle_id" name="vehicle_id" required>
                            <option value="">Seleccione un vehículo...</option>
                            @foreach($vehicles as $v)
                                @php $vText = trim(($v->code ?? '') . ' - ' . ($v->plate ?? $v->name ?? 'Vehículo #' . $v->id), ' -'); @endphp
                                <option value="{{ $v->id }}">{{ $vText }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="maintenance_type" class="font-weight-bold">Tipo de mantenimiento</label>
                        <select class="form-control" id="maintenance_type" name="maintenance_type" required>
                            <option value="PREVENTIVO">Preventivo</option>
                            <option value="LIMPIEZA">Limpieza</option>
                            <option value="REPARACION">Reparación</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="day_of_week" class="font-weight-bold">Día de la semana</label>
                        <select class="form-control" id="day_of_week" name="day_of_week" required>
                            <option value="1">Lunes</option>
                            <option value="2">Martes</option>
                            <option value="3">Miércoles</option>
                            <option value="4">Jueves</option>
                            <option value="5">Viernes</option>
                            <option value="6">Sábado</option>
                            <option value="7">Domingo</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="start_time" class="font-weight-bold">Hora de inicio</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="end_time" class="font-weight-bold">Hora de fin</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" required>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="employee_id" class="font-weight-bold">Responsable</label>
                        <select class="form-control" id="employee_id" name="employee_id" required>
                            <option value="">Seleccione un responsable...</option>
                            @foreach($employees as $emp)
                                @php $empText = trim(($emp->names ?? '') . ' ' . ($emp->last_names ?? '')); @endphp
                                <option value="{{ $emp->id }}">{{ $empText }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="bi bi-plus-lg mr-1"></i> Guardar horario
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
    const baseUrl   = "{{ route('admin.maintenances.schedules.index', $maintenance->id) }}";

    function loadSchedules() {
        $.get(baseUrl, function (res) {
            let html = '';
            if (!res.data || res.data.length === 0) {
                html = '<tr><td colspan="9" class="text-center text-muted py-4">No hay horarios registrados para este mantenimiento.</td></tr>';
            } else {
                res.data.forEach(s => {
                    html += `
                        <tr>
                            <td class="align-middle font-weight-bold">${s.day_name}</td>
                            <td class="align-middle">${s.vehicle_name}</td>
                            <td class="align-middle">${s.employee_name}</td>
                            <td class="align-middle">${s.type_label}</td>
                            <td class="align-middle">${s.start_time_fmt}</td>
                            <td class="align-middle">${s.end_time_fmt}</td>
                           <td class="align-middle text-center">
                                <a href="${s.days_url}" class="btn btn-primary btn-sm" title="Ver días (${s.days_count})">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                            <td class="align-middle text-center">
                                <button type="button" class="btn btn-info btn-sm btn-edit-schedule"
                                    data-id="${s.id}" data-vehicle="${s.vehicle_id}" data-type="${s.maintenance_type}"
                                    data-day="${s.day_of_week}" data-start="${s.start_time}" data-end="${s.end_time}"
                                    data-employee="${s.employee_id}">
                                    <i class="bi bi-pencil-fill text-white"></i>
                                </button>
                            </td>
                            <td class="align-middle text-center">
                                <button type="button" class="btn btn-danger btn-sm btn-delete-schedule"
                                    data-id="${s.id}" data-label="${s.day_name} - ${s.vehicle_name}">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </td>
                        </tr>`;
                });
            }
            $('#schedulesBody').html(html);
        });
    }

    $('#btnNewSchedule').on('click', function () {
        $('#scheduleForm')[0].reset();
        $('#schedule_id').val('');
        $('#scheduleErrors').addClass('d-none').empty();
        $('#scheduleModalTitle').text('Registrar horario');
        $('#scheduleModal').modal('show');
    });

    $(document).on('click', '.btn-edit-schedule', function () {
        $('#scheduleErrors').addClass('d-none').empty();
        $('#schedule_id').val($(this).data('id'));
        $('#vehicle_id').val($(this).data('vehicle'));
        $('#maintenance_type').val($(this).data('type'));
        $('#day_of_week').val($(this).data('day'));
        $('#start_time').val($(this).data('start'));
        $('#end_time').val($(this).data('end'));
        $('#employee_id').val($(this).data('employee'));
        $('#scheduleModalTitle').text('Editar horario');
        $('#scheduleModal').modal('show');
    });

    $('#scheduleForm').on('submit', function (e) {
        e.preventDefault();
        const id     = $('#schedule_id').val();
        const url    = id ? `${baseUrl}/${id}` : baseUrl;
        const method = id ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: method,
            headers: { 'X-CSRF-TOKEN': csrfToken },
            data: {
                vehicle_id: $('#vehicle_id').val(),
                maintenance_type: $('#maintenance_type').val(),
                day_of_week: $('#day_of_week').val(),
                start_time: $('#start_time').val(),
                end_time: $('#end_time').val(),
                employee_id: $('#employee_id').val(),
            },
            success: function (res) {
                $('#scheduleModal').modal('hide');
                loadSchedules();
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Éxito', res.message, 'success');
                } else {
                    alert(res.message);
                }
            },
            error: function (xhr) {
                let msg = xhr.responseJSON?.message || 'Error al guardar horario.';
                if (xhr.responseJSON?.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                }
                $('#scheduleErrors').removeClass('d-none').html(msg);
            }
        });
    });

    $(document).on('click', '.btn-delete-schedule', function () {
        const id    = $(this).data('id');
        const label = $(this).data('label');

        const doDelete = () => {
            $.ajax({
                url: `${baseUrl}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    loadSchedules();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Eliminado', res.message, 'success');
                    } else {
                        alert(res.message);
                    }
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON?.message || 'Error al eliminar.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', msg, 'error');
                    } else {
                        alert(msg);
                    }
                }
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '¿Eliminar horario?',
                text: `Se eliminará "${label}" y TODOS sus días programados generados.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar todo',
                cancelButtonText: 'Cancelar'
            }).then(result => { if (result.isConfirmed) doDelete(); });
        } else if (confirm(`¿Eliminar "${label}" y todos sus días generados?`)) {
            doDelete();
        }
    });
});
</script>
@stop