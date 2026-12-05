@extends('adminlte::page')

@section('title', 'Proyecto RSU - Feriados')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Listado de Feriados</h4>
        <div class="d-flex flex-wrap gap-2">
            @can('holidays.create')
            <button type="button" class="btn btn-success" id="btnLoadPeru">
                <i class="bi bi-calendar2-week"></i> Cargar Feriados Perú
            </button>
            <button type="button" class="btn btn-primary" id="btnNuevo">
                <i class="bi bi-plus-lg"></i> Nuevo Feriado
            </button>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card holiday-stat-card holiday-stat-total mb-0">
                <div class="card-body">
                    <div class="holiday-stat-value" id="statTotal">0</div>
                    <div class="holiday-stat-label">Total Feriados</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card holiday-stat-card holiday-stat-active mb-0">
                <div class="card-body">
                    <div class="holiday-stat-value" id="statActive">0</div>
                    <div class="holiday-stat-label">Feriados Activos</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card holiday-stat-card holiday-stat-upcoming mb-0">
                <div class="card-body">
                    <div class="holiday-stat-value" id="statUpcoming">0</div>
                    <div class="holiday-stat-label">Próximos Feriados</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card holiday-stat-card holiday-stat-year mb-0">
                <div class="card-body">
                    <div class="holiday-stat-value" id="statYear">{{ $year }}</div>
                    <div class="holiday-stat-label">Año Actual</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="holidayFilters" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="filterStartDate">Fecha inicio</label>
                    <input type="date" id="filterStartDate" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterEndDate">Fecha fin</label>
                    <input type="date" id="filterEndDate" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterStatus">Estado</label>
                    <select id="filterStatus" class="form-select">
                        <option value="Todos">Todos</option>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="filterYear">Año</label>
                    <select id="filterYear" class="form-select">
                        @for ($optionYear = now()->year - 1; $optionYear <= now()->year + 2; $optionYear++)
                            <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnClearFilters"><i class="bi bi-x-circle"></i> Limpiar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Día</th>
                        <th>Creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="formModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content holiday-modal-content">
                <div class="modal-header holiday-modal-header text-white">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="formModalLabel">
                        <i class="bi bi-calendar-event"></i> Nuevo Día Feriado
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body holiday-modal-body"></div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .holiday-stat-card {
            border: 0;
            color: #fff;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
        }

        .holiday-stat-total { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
        .holiday-stat-active { background: linear-gradient(135deg, #16a34a, #15803d); }
        .holiday-stat-upcoming { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .holiday-stat-year { background: linear-gradient(135deg, #0891b2, #0e7490); }

        .holiday-stat-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
        }

        .holiday-stat-label {
            margin-top: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            opacity: 0.95;
        }

        .holiday-form .form-control,
        .holiday-form .form-select {
            border-radius: 6px;
        }

        .holiday-status-toggle {
            min-width: 118px;
            font-weight: 600;
        }

        #formModal .modal-dialog {
            max-width: min(760px, calc(100vw - 1.5rem));
        }

        .holiday-modal-header {
            background: linear-gradient(90deg, #052948, #073b67);
            border-bottom: 0;
        }

        .holiday-modal-body {
            padding-top: 1.25rem;
        }

        .holiday-info-box {
            border-color: #93c5fd;
            background: #eff6ff;
            color: #1e3a8a;
        }

        .holiday-form-actions .btn {
            min-width: 130px;
            font-weight: 600;
        }
    </style>
@stop

@section('js')
    <script>
        function holidayErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) return Object.values(response.errors).flat().join('\n');
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeHolidayHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function updateHolidayStats(stats) {
            $('#statTotal').text(stats.total ?? 0);
            $('#statActive').text(stats.active ?? 0);
            $('#statUpcoming').text(stats.upcoming ?? 0);
            $('#statYear').text(stats.year ?? $('#filterYear').val());
        }

        var holidaysTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.holidays.index') }}",
                data: function(data) {
                    data.start_date = $('#filterStartDate').val();
                    data.end_date = $('#filterEndDate').val();
                    data.status = $('#filterStatus').val();
                    data.year = $('#filterYear').val();
                },
                dataSrc: function(json) {
                    updateHolidayStats(json.stats || {});
                    return json.data || [];
                }
            },
            processing: true,
            order: [[0, 'desc']],
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'holiday_date' },
                { data: 'description', render: function(data) { return escapeHolidayHtml(data); } },
                {
                    data: 'status',
                    orderable: false,
                    render: function(data, type, row) {
                        var active = data === 'Activo';
                        if (typeof rsuCan !== 'function' || !rsuCan('holidays.edit')) {
                            return '<span class="badge ' + (active ? 'bg-success' : 'bg-secondary') + '">' + escapeHolidayHtml(data) + '</span>';
                        }
                        return '<button type="button" class="btn btn-sm holiday-status-toggle ' +
                            (active ? 'btn-success' : 'btn-outline-secondary') +
                            '" data-id="' + row.id + '" title="' + (active ? 'Clic para desactivar' : 'Clic para activar') + '">' +
                            '<i class="bi ' + (active ? 'bi-toggle-on' : 'bi-toggle-off') + '"></i> ' +
                            escapeHolidayHtml(data) +
                            '</button>';
                    }
                },
                {
                    data: 'weekday',
                    render: function(data) {
                        return '<span class="badge bg-info text-dark">' + escapeHolidayHtml(data) + '</span>';
                    }
                },
                { data: 'created_at' },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && (rsuCan('holidays.edit') || rsuCan('holidays.delete')),
                    render: function(data) {
                        var html = '';
                        if (typeof rsuCan === 'function' && rsuCan('holidays.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-warning btnEditar" data-id="' + data + '" title="Editar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('holidays.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '" title="Eliminar"><i class="bi bi-trash3"></i></button>';
                        }
                        return html ? '<div class="d-flex gap-1">' + html + '</div>' : '<span class="text-muted">-</span>';
                    }
                }
            ]
        });

        function bindHolidayWeekdayHint() {
            var $date = $('#formModal .frmHoliday input[name="holiday_date"]');
            var $hint = $('#formModal #holidayWeekdayHint');
            if (!$date.length || !$hint.length) {
                return;
            }

            var weekdayNames = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

            function refreshWeekdayHint() {
                var value = $date.val();
                if (!value) {
                    $hint.text('Día: Seleccione una fecha');
                    return;
                }

                var parts = value.split('-');
                var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 12, 0, 0);
                $hint.text('Día: ' + (weekdayNames[date.getDay()] || '—'));
            }

            $date.off('change.holidayWeekday input.holidayWeekday').on('change.holidayWeekday input.holidayWeekday', refreshWeekdayHint);
            refreshWeekdayHint();
        }

        function openHolidayForm(url, titleHtml) {
            $.get(url).done(function(response) {
                $('#formModalLabel').html(titleHtml);
                $('#formModal .modal-body').html(response);
                $('#formModal').modal('show');
                window.setTimeout(bindHolidayWeekdayHint, 80);
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: holidayErrorMessage(error), icon: 'error' });
            });
        }

        $('#btnNuevo').on('click', function() {
            openHolidayForm(
                "{{ route('admin.holidays.create') }}",
                '<i class="bi bi-calendar-event"></i> Nuevo Día Feriado'
            );
        });

        $(document).on('click', '.btnEditar', function() {
            openHolidayForm(
                "{{ url('admin/holidays') }}/" + $(this).data('id') + '/edit',
                '<i class="bi bi-calendar-event"></i> Editar Día Feriado'
            );
        });

        $(document).on('click', '.holiday-status-toggle', function() {
            var button = $(this);
            var id = button.data('id');
            button.prop('disabled', true);
            $.ajax({
                url: "{{ url('admin/holidays') }}/" + id + "/status",
                type: 'POST',
                data: {
                    _method: 'PATCH',
                    _token: '{{ csrf_token() }}'
                },
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function(response) {
                holidaysTable.ajax.reload(null, false);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: response.message,
                    showConfirmButton: false,
                    timer: 2200
                });
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: holidayErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        });

        $('#holidayFilters').on('submit', function(event) {
            event.preventDefault();
            holidaysTable.ajax.reload();
        });

        $('#btnClearFilters').on('click', function() {
            $('#filterStartDate').val('');
            $('#filterEndDate').val('');
            $('#filterStatus').val('Todos');
            $('#filterYear').val('{{ $year }}');
            holidaysTable.ajax.reload();
        });

        $('#filterYear').on('change', function() {
            holidaysTable.ajax.reload();
        });

        $('#btnLoadPeru').on('click', function() {
            var year = $('#filterYear').val() || '{{ $year }}';
            Swal.fire({
                title: '¿Cargar feriados oficiales?',
                text: 'Se importarán o actualizarán los feriados de Perú para el año ' + year + '.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, cargar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ route('admin.holidays.load-peru') }}",
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        year: year
                    }
                }).done(function(response) {
                    holidaysTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: holidayErrorMessage(error), icon: 'error' });
                });
            });
        });

        $(document).on('submit', '.frmHoliday', function(event) {
            event.preventDefault();
            var form = this;
            var button = $(form).find('[type="submit"]');
            button.prop('disabled', true);
            $.ajax({
                url: $(form).attr('action'),
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function(response) {
                $('#formModal').modal('hide');
                holidaysTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: holidayErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'El feriado dejará de considerarse en las programaciones.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/holidays') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    holidaysTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: holidayErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop
