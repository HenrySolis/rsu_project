@extends('adminlte::page')

@section('title', 'Dashboard de Programaciones')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Dashboard General</h4>
        @can('scheduling.view')
        <a href="{{ route('admin.schedules.index') }}" class="btn btn-primary">
            <i class="bi bi-calendar2-week"></i> Ir al Módulo de Programación
        </a>
        @endcan
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card rsu-kpi rsu-kpi-blue mb-0"><div class="card-body">
                <div class="rsu-kpi-value" id="kpiTotal">{{ $initial['stats']['total'] ?? 0 }}</div>
                <div class="rsu-kpi-label">Total Programaciones</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card rsu-kpi rsu-kpi-green mb-0"><div class="card-body">
                <div class="rsu-kpi-value" id="kpiComplete">{{ $initial['stats']['complete'] ?? 0 }}</div>
                <div class="rsu-kpi-label">Programaciones Completas</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card rsu-kpi rsu-kpi-red mb-0"><div class="card-body">
                <div class="rsu-kpi-value" id="kpiIncomplete">{{ $initial['stats']['incomplete'] ?? 0 }}</div>
                <div class="rsu-kpi-label">Programaciones Incompletas</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card rsu-kpi rsu-kpi-yellow mb-0"><div class="card-body">
                <div class="rsu-kpi-value" id="kpiMissing">{{ $initial['stats']['missing_staff'] ?? 0 }}</div>
                <div class="rsu-kpi-label">Personal Faltante</div>
            </div></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="dashboardFilters" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="dashDate">Fecha</label>
                    <input type="date" id="dashDate" class="form-control" value="{{ $date }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="dashShift">Turno</label>
                    <select id="dashShift" class="form-select">
                        <option value="all">Todos los turnos</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected($shiftId === $shift->id)>{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Buscar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3" id="zoneCards"></div>

    <div class="modal fade" id="editorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Editor de Programación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
.rsu-kpi { border: 0; color: #fff; }
.rsu-kpi-blue { background: linear-gradient(135deg, #0d6efd, #084298); }
.rsu-kpi-green { background: linear-gradient(135deg, #198754, #146c43); }
.rsu-kpi-red { background: linear-gradient(135deg, #dc3545, #b02a37); }
.rsu-kpi-yellow { background: linear-gradient(135deg, #ffc107, #cc9a06); color: #212529; }
.rsu-kpi-value { font-size: 2rem; font-weight: 700; line-height: 1; }
.rsu-kpi-label { font-size: 0.95rem; opacity: 0.95; }
.zone-card { border: 0; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
.zone-card .card-header::after { content: none; }
.zone-card-header-complete { background: #198754; color: #fff; }
.zone-card-header-incomplete { background: #dc3545; color: #fff; }
.zone-staff-bar { display: flex; border-radius: 8px; overflow: hidden; }
.zone-staff-present { flex: 1; background: #d1e7dd; color: #0f5132; padding: .5rem; text-align: center; font-weight: 600; }
.zone-staff-missing { flex: 1; background: #f8d7da; color: #842029; padding: .5rem; text-align: center; font-weight: 600; }
</style>
@stop

@section('js')
<script>
function renderZoneCards(zones) {
    var html = '';
    if (!zones.length) {
        html = '<div class="col-12"><div class="alert alert-info mb-0">No hay programaciones para la fecha y turno seleccionados.</div></div>';
    }
    zones.forEach(function (zone) {
        var headerClass = zone.is_complete ? 'zone-card-header-complete' : 'zone-card-header-incomplete';
        var statusLabel = zone.is_complete ? 'Completo' : 'Incompleto';
        html += '<div class="col-md-6 col-xl-4"><div class="card zone-card">' +
            '<div class="card-header ' + headerClass + ' d-flex align-items-center gap-2">' +
            '<strong>' + (zone.zone_name || 'Sin zona') + '</strong><span class="badge bg-light text-dark ms-auto ml-auto">' + statusLabel + '</span></div>' +
            '<div class="card-body"><table class="table table-sm mb-3"><tbody>' +
            '<tr><th>Turno</th><td>' + (zone.schedules[0]?.shift || '—') + '</td></tr>' +
            '<tr><th>Grupo</th><td>' + (zone.schedules[0]?.group || '—') + '</td></tr>' +
            '<tr><th>Vehículo</th><td>' + (zone.schedules[0]?.vehicle || '—') + '</td></tr></tbody></table>' +
            '<div class="zone-staff-bar mb-3"><div class="zone-staff-present"><i class="bi bi-person-check"></i> ' + zone.present + ' Presentes</div>' +
            '<div class="zone-staff-missing"><i class="bi bi-person-x"></i> ' + zone.missing + ' Faltantes</div></div>' +
            (typeof rsuCan === 'function' && rsuCan('scheduling.view')
                ? '<button type="button" class="btn btn-primary w-100 btnZoneDetails" data-schedule-id="' + zone.primary_schedule_id + '"><i class="bi bi-eye"></i> Ver Detalles</button>'
                : '') +
            '</div></div></div>';
    });
    $('#zoneCards').html(html);
}

function loadDashboard() {
    $.get("{{ route('admin.schedules.dashboard') }}", {
        date: $('#dashDate').val(),
        shift_id: $('#dashShift').val()
    }).done(function (payload) {
        $('#kpiTotal').text(payload.stats.total);
        $('#kpiComplete').text(payload.stats.complete);
        $('#kpiIncomplete').text(payload.stats.incomplete);
        $('#kpiMissing').text(payload.stats.missing_staff);
        renderZoneCards(payload.zones || []);
    }).fail(function (error) {
        var msg = window.rsuValidationMessage ? window.rsuValidationMessage(error.responseJSON) : 'No se pudo actualizar el dashboard.';
        Swal.fire({ icon: 'error', title: 'Error', text: msg });
    });
}

renderZoneCards(@json($initial['zones'] ?? []));
$('#dashboardFilters').on('submit', function (e) { e.preventDefault(); loadDashboard(); });

$(document).on('click', '.btnZoneDetails', function () {
    var id = $(this).data('schedule-id');
    $.get("{{ url('admin/schedules/dashboard') }}/" + id + "/editor", { _token: '{{ csrf_token() }}' }).done(function (html) {
        $('#editorModal .modal-body').html(html);
        $('#editorModal').modal('show');
    }).fail(function (error) {
        var msg = window.rsuValidationMessage ? window.rsuValidationMessage(error.responseJSON) : 'No se pudieron cargar los detalles de la programación.';
        Swal.fire({ icon: 'error', title: 'Error', text: msg });
    });
});

$(document).on('submit', '.frmScheduleEditor', function (e) {
    e.preventDefault();
    var form = this;
    $.ajax({
        url: $(form).attr('action'),
        type: 'POST',
        data: new FormData(form),
        processData: false,
        contentType: false
    }).done(function (response) {
        $('#editorModal').modal('hide');
        loadDashboard();
        Swal.fire('Proceso exitoso', response.message, 'success');
    }).fail(function (error) {
        var msg = window.rsuValidationMessage ? window.rsuValidationMessage(error.responseJSON) : 'Error al guardar.';
        Swal.fire({ icon: 'error', title: 'Error', text: msg });
    });
});
</script>
@stop
