@extends('adminlte::page')

@section('title', 'Proyecto RSU - Vacaciones')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <h4 class="mb-0">Lista de Vacaciones</h4>
            <div class="d-flex align-items-center gap-2 ms-auto ml-auto">
                <label for="vacationYear" class="mb-0">Año</label>
                <select id="vacationYear" class="form-select" style="width: auto">
                    @for ($optionYear = now()->year - 1; $optionYear <= now()->year + 1; $optionYear++)
                        <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                    @endfor
                </select>
                @can('vacations.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-plus-lg"></i> Nueva Solicitud
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle" id="DataTable" style="width:100%">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha solicitud</th>
                        <th>Fecha de inicio</th>
                        <th>Fecha de fin</th>
                        <th>Días</th>
                        <th>Estado</th>
                        <th>Días disponibles</th>
                        <th>Notas</th>
                        <th>Acciones</th>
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

@section('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css">
    <style>
        #formModal .modal-dialog {
            max-width: min(760px, calc(100vw - 2rem));
            margin: 1rem auto;
        }

        #formModal .modal-content,
        #formModal .modal-body {
            overflow-x: hidden;
        }

        #formModal .modal-body {
            padding: 1.25rem 1.5rem;
        }

        .vacation-form .form-control,
        .vacation-form .form-select {
            border-radius: 6px;
        }

        .vacation-form .select2-container .select2-selection--single {
            height: 38px;
            border-color: #ced4da;
            border-radius: 6px;
        }

        .vacation-form .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .vacation-form .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    <script src="{{ asset('js/employee-select2.js') }}?v={{ filemtime(public_path('js/employee-select2.js')) }}"></script>
    <script>
        function vacationErrorMessage(error) {
            var response = error.responseJSON || {};
            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        function escapeVacationHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        var vacationTable = $('#DataTable').DataTable({
            ajax: {
                url: "{{ route('admin.vacations.index') }}",
                data: function(data) {
                    data.year = $('#vacationYear').val();
                },
                dataSrc: 'data'
            },
            processing: true,
            language: {
                url: "https://cdn.datatables.net/plug-ins/2.1.8/i18n/es-ES.json"
            },
            columns: [
                { data: 'dni' },
                { data: 'employee_name' },
                { data: 'created_at' },
                { data: 'start_date' },
                { data: 'end_date' },
                { data: 'days_requested' },
                {
                    data: 'status',
                    render: function(data) {
                        var colors = { Pendiente: 'warning', Aprobada: 'success', Rechazada: 'danger' };
                        return '<span class="badge bg-' + (colors[data] || 'secondary') + '">' + escapeVacationHtml(data) + '</span>';
                    }
                },
                { data: 'available_days', render: function(data) { return escapeVacationHtml(data) + ' días'; } },
                { data: 'notes', defaultContent: '-', render: function(data) { return escapeVacationHtml(data || '-'); } },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && (rsuCan('vacations.edit') || rsuCan('vacations.delete')),
                    render: function(data, type, row) {
                        if (row.status !== 'Pendiente') return '<span class="text-muted">-</span>';
                        var html = '';
                        if (typeof rsuCan === 'function' && rsuCan('vacations.edit')) {
                            html += '<button type="button" class="btn btn-sm btn-success btnAprobar" data-id="' + row.id + '" title="Aprobar"><i class="bi bi-check-lg"></i></button>' +
                                '<button type="button" class="btn btn-sm btn-danger btnRechazar" data-id="' + row.id + '" title="Rechazar"><i class="bi bi-x-lg"></i></button>' +
                                '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + row.id + '" title="Editar"><i class="bi bi-pencil-square"></i></button>';
                        }
                        if (typeof rsuCan === 'function' && rsuCan('vacations.delete')) {
                            html += '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + row.id + '" title="Eliminar"><i class="bi bi-trash3"></i></button>';
                        }
                        return html ? '<div class="d-flex gap-1">' + html + '</div>' : '<span class="text-muted">-</span>';
                    }
                }
            ]
        });

        $('#vacationYear').on('change', function() {
            vacationTable.ajax.reload();
        });

        function parseYmdToUtcMs(ymd) {
            if (!ymd) return null;
            var match = String(ymd).match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!match) return null;
            return Date.UTC(parseInt(match[1], 10), parseInt(match[2], 10) - 1, parseInt(match[3], 10));
        }

        function formatUtcMsToYmd(ms) {
            var d = new Date(ms);
            var year = d.getUTCFullYear();
            var month = String(d.getUTCMonth() + 1).padStart(2, '0');
            var day = String(d.getUTCDate()).padStart(2, '0');
            return year + '-' + month + '-' + day;
        }

        function addDaysYmd(ymd, deltaDays) {
            var ms = parseYmdToUtcMs(ymd);
            if (ms === null) return '';
            return formatUtcMsToYmd(ms + (deltaDays * 86400000));
        }

        function diffDaysInclusive(startYmd, endYmd) {
            var startMs = parseYmdToUtcMs(startYmd);
            var endMs = parseYmdToUtcMs(endYmd);
            if (startMs === null || endMs === null || endMs < startMs) return null;
            return Math.round((endMs - startMs) / 86400000) + 1;
        }

        function getVacationState() {
            var $fields = $('#formModal .vacation-form-fields');
            var today = String($fields.data('today') || '');
            var annualLimit = parseInt($fields.data('annual-limit') || 30, 10);
            var pendingList = ($fields.data('pending-employees') || []).map(function(id) { return String(id); });
            var approvedMap = $fields.data('approved-days') || {};

            var employeeId = String($fields.find('#employee_id').val() || '');
            var startDate = String($fields.find('#start_date').val() || '');
            var endDate = String($fields.find('#end_date').val() || '');
            var daysRequested = parseInt($fields.find('#days_requested').val(), 10);
            var targetYear = startDate ? startDate.slice(0, 4) : (today ? today.slice(0, 4) : String(new Date().getFullYear()));

            var hasPending = Boolean(employeeId) && pendingList.indexOf(employeeId) !== -1;
            var approvedDays = (employeeId && approvedMap[employeeId] && approvedMap[employeeId][targetYear])
                ? parseInt(approvedMap[employeeId][targetYear], 10)
                : 0;
            var availableDays = Math.max(0, annualLimit - approvedDays);
            var exceedsAnnual = Boolean(employeeId) && !isNaN(daysRequested) && daysRequested > availableDays;

            return {
                $fields: $fields,
                today: today,
                annualLimit: annualLimit,
                employeeId: employeeId,
                startDate: startDate,
                endDate: endDate,
                daysRequested: daysRequested,
                targetYear: targetYear,
                hasPending: hasPending,
                approvedDays: approvedDays,
                availableDays: availableDays,
                exceedsAnnual: exceedsAnnual
            };
        }

        function syncVacationFormState() {
            var state = getVacationState();
            if (!state.$fields.length) return;

            var minEnd = state.startDate && (!state.today || state.startDate >= state.today) ? state.startDate : state.today;
            if (minEnd) {
                state.$fields.find('#end_date').attr('min', minEnd);
            }

            state.$fields.find('#pending_request_warning').toggleClass('d-none', !state.hasPending);

            var $hint = state.$fields.find('#days_balance_hint');
            var $limitWarning = state.$fields.find('#annual_limit_warning');
            if (state.employeeId) {
                $hint.text('Disponibles para ' + state.targetYear + ': ' + state.availableDays + ' de ' + state.annualLimit + ' días (' + state.approvedDays + ' aprobados).');

                if (state.exceedsAnnual) {
                    $limitWarning
                        .text('Supera el tope anual de ' + state.annualLimit + ' días. Disponibles: ' + state.availableDays + ' días.')
                        .removeClass('d-none');
                } else {
                    $limitWarning.addClass('d-none').text('');
                }
            } else {
                $hint.text('Saldo anual de referencia: ' + state.annualLimit + ' días.');
                $limitWarning.addClass('d-none').text('');
            }
        }

        function updateEndDateFromDays() {
            var $fields = $('#formModal .vacation-form-fields');
            var startDate = $fields.find('#start_date').val();
            var days = parseInt($fields.find('#days_requested').val(), 10);
            if (startDate && !isNaN(days) && days >= 1) {
                $fields.find('#end_date').val(addDaysYmd(startDate, days - 1));
            }
        }

        function updateDaysFromEndDate() {
            var $fields = $('#formModal .vacation-form-fields');
            var startDate = $fields.find('#start_date').val();
            var endDate = $fields.find('#end_date').val();
            var days = diffDaysInclusive(startDate, endDate);
            if (days !== null) {
                $fields.find('#days_requested').val(days);
            }
        }

        $(document).on('input change', '#formModal .vacation-form-fields #days_requested', function() {
            updateEndDateFromDays();
            syncVacationFormState();
        });

        $(document).on('change', '#formModal .vacation-form-fields #start_date', function() {
            var $fields = $('#formModal .vacation-form-fields');
            var startDate = $(this).val();
            var endDate = $fields.find('#end_date').val();
            var days = parseInt($fields.find('#days_requested').val(), 10);

            if (startDate && !isNaN(days) && days >= 1) {
                updateEndDateFromDays();
            } else if (startDate && endDate && endDate >= startDate) {
                updateDaysFromEndDate();
            } else if (startDate && endDate && endDate < startDate) {
                $fields.find('#end_date').val('');
            }
            syncVacationFormState();
        });

        $(document).on('change', '#formModal .vacation-form-fields #end_date', function() {
            updateDaysFromEndDate();
            syncVacationFormState();
        });

        $(document).on('change', '#formModal .vacation-form-fields #employee_id', function() {
            syncVacationFormState();
        });

        $('#btnNuevo').on('click', function() {
            $.get("{{ route('admin.vacations.create') }}")
                .done(function(response) {
                    $('#formModalLabel').text('Nueva Solicitud de Vacaciones');
                    $('#formModal .modal-body').html(response);
                    syncVacationFormState();
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
                })
                .fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');
            $.get("{{ url('admin/vacations') }}/" + id + '/edit')
                .done(function(response) {
                    $('#formModalLabel').text('Editar Solicitud de Vacaciones');
                    $('#formModal .modal-body').html(response);
                    syncVacationFormState();
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
                })
                .fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
        });

        $('#formModal').on('hidden.bs.modal', function() {
            if (typeof window.destroyRsuEmployeeSelect === 'function') {
                window.destroyRsuEmployeeSelect($(this));
            }
        });

        $(document).on('submit', '.frmVacation', function(event) {
            event.preventDefault();
            var state = getVacationState();

            if (state.hasPending) {
                syncVacationFormState();
                Swal.fire({
                    title: 'Solicitud bloqueada',
                    text: 'El personal seleccionado ya tiene una solicitud de vacaciones en estado Pendiente.',
                    icon: 'warning'
                });
                return;
            }

            if (state.today && state.startDate && state.startDate < state.today) {
                Swal.fire({
                    title: 'Fecha inválida',
                    text: 'La fecha de inicio no puede ser anterior a la fecha actual.',
                    icon: 'warning'
                });
                return;
            }

            if (state.startDate && state.endDate && state.endDate < state.startDate) {
                Swal.fire({
                    title: 'Fecha inválida',
                    text: 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
                    icon: 'warning'
                });
                return;
            }

            if (state.exceedsAnnual) {
                syncVacationFormState();
                Swal.fire({
                    title: 'Tope anual excedido',
                    text: 'Para ' + state.targetYear + ', el empleado solo dispone de ' + state.availableDays + ' días de los ' + state.annualLimit + ' permitidos.',
                    icon: 'warning'
                });
                return;
            }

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
                vacationTable.ajax.reload(null, false);
                Swal.fire('Proceso exitoso', response.message, 'success');
            }).fail(function(error) {
                Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
            }).always(function() {
                button.prop('disabled', false);
            });
        });

        function updateVacationStatus(id, action, confirmation) {
            Swal.fire({
                title: confirmation,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, continuar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/vacations') }}/" + id + '/' + action,
                    type: 'POST',
                    data: { _method: 'PATCH', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    vacationTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
            });
        }

        $(document).on('click', '.btnAprobar', function() {
            updateVacationStatus($(this).data('id'), 'approve', '¿Desea aprobar esta solicitud?');
        });

        $(document).on('click', '.btnRechazar', function() {
            updateVacationStatus($(this).data('id'), 'reject', '¿Desea rechazar esta solicitud?');
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro de eliminar?',
                text: 'Esta acción no se puede revertir.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "{{ url('admin/vacations') }}/" + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' }
                }).done(function(response) {
                    vacationTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                }).fail(function(error) {
                    Swal.fire({ title: 'Ocurrió un error', text: vacationErrorMessage(error), icon: 'error' });
                });
            });
        });
    </script>
@stop