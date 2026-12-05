@extends('adminlte::page')

@section('title', 'Proyecto RSU - Asistencias')

@section('content')
    <div class="card mb-3 shadow-sm">
        <div class="card-body py-3">
            <form id="filterForm" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="start_date" class="form-label fw-bold" style="font-size: 0.9rem;">Fecha de inicio</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="{{ \Carbon\Carbon::now('America/Lima')->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label fw-bold" style="font-size: 0.9rem;">Fecha de fin</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="{{ \Carbon\Carbon::now('America/Lima')->format('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                    <label for="employee_search" class="form-label fw-bold" style="font-size: 0.9rem;">Buscar empleado</label>
                    <input type="text" class="form-control" id="employee_search" name="employee_search" placeholder="DNI, nombre o apellido...">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn text-white w-100" style="background-color: #002147;"><i class="bi bi-funnel-fill"></i> Filtrar</button>
                    <button type="button" class="btn btn-light border w-100" id="btnLimpiar"><i class="bi bi-eraser-fill"></i> Limpiar</button>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Control de Asistencias</h4>
            <div class="ms-auto ml-auto">
                <button type="button" class="btn btn-secondary me-2" id="btnRecargar" title="Actualizar registros">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <a href="{{ route('admin.attendances.kiosk') }}" target="_blank" class="btn btn-warning me-2 text-dark fw-bold">
                    <i class="bi bi-display"></i> Kiosco de Marcación
                </a>
                @can('attendances.create')
                <button type="button" class="btn btn-info text-white" id="btnNuevo">
                    <i class="bi bi-clipboard2-check-fill"></i> Registro Manual
                </button>
                @endcan
            </div>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped" id="DataTable">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Turno</th>
                        <th>Tipo</th>
                        <th>Estado</th>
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
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="formModalLabel">Asistencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css">
    <style>
        .attendance-form .form-control, .attendance-form .form-select {
            border-radius: 8px;
        }

        .attendance-form .select2-container .select2-selection--single {
            height: 38px;
            border-color: #ced4da;
            border-radius: 8px;
        }

        .attendance-form .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .attendance-form .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>
    <script src="{{ asset('js/employee-select2.js') }}?v={{ filemtime(public_path('js/employee-select2.js')) }}"></script>
    <script>
        function escapeHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function mensajeError(err) {
            var response = err.responseJSON || {};
            if (response.errors) {
                return Object.values(response.errors).flat().join('\n');
            }
            return response.message || 'Ocurrió un error inesperado.';
        }

        var attendancesTable = $('#DataTable').DataTable({
            order: [],
            ajax: {
                url: "{{ route('admin.attendances.index') }}",
                data: function(d) {
                    d.start_date = $('#start_date').val();
                    d.end_date = $('#end_date').val();
                    d.employee_search = $('#employee_search').val();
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
                { data: 'date' },
                { data: 'time' },
                { data: 'shift' },
                { 
                    data: 'type',
                    render: function(data) {
                        var color = data === 'Entrada' ? 'success' : 'secondary';
                        var icon = data === 'Entrada' ? 'box-arrow-in-right' : 'box-arrow-left';
                        return '<span class="badge bg-' + color + '"><i class="bi bi-' + icon + '"></i> ' + escapeHtml(data) + '</span>';
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        var color = data === 'Presente' ? 'primary' : 'danger';
                        return '<span class="badge bg-' + color + '">' + escapeHtml(data) + '</span>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('attendances.edit'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('attendances.edit')) return '';
                        return '<button type="button" class="btn btn-sm btn-primary btnEditar" data-id="' + data + '"><i class="bi bi-pencil-square"></i></button>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    visible: typeof rsuCan === 'function' && rsuCan('attendances.delete'),
                    render: function(data) {
                        if (typeof rsuCan !== 'function' || !rsuCan('attendances.delete')) return '';
                        return '<button type="button" class="btn btn-sm btn-danger btnEliminar" data-id="' + data + '"><i class="bi bi-trash3-fill"></i></button>';
                    }
                }
            ]
        });

        function parseTimeToMinutes(timeStr) {
            if (!timeStr) {
                return null;
            }
            var parts = String(timeStr).split(':');
            if (parts.length < 2) {
                return null;
            }
            var hours = parseInt(parts[0], 10);
            var minutes = parseInt(parts[1], 10);
            if (isNaN(hours) || isNaN(minutes)) {
                return null;
            }
            return (hours * 60) + minutes;
        }

        function detectShiftFromTime(timeStr) {
            var currentMinutes = parseTimeToMinutes(timeStr);
            if (currentMinutes === null) {
                return '';
            }

            var matchedValue = '';
            $('#formModal #shift option').each(function() {
                var $opt = $(this);
                var val = $opt.val();
                if (!val) {
                    return;
                }

                var startStr = $opt.attr('data-start');
                var endStr = $opt.attr('data-end');

                if (!startStr || !endStr) {
                    var match = ($opt.text() || val).match(/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/);
                    if (!match) {
                        return;
                    }
                    startStr = match[1];
                    endStr = match[2];
                }

                var startMinutes = parseTimeToMinutes(startStr);
                var endMinutes = parseTimeToMinutes(endStr);
                if (startMinutes === null || endMinutes === null) {
                    return;
                }

                var inRange = startMinutes < endMinutes
                    ? (currentMinutes >= startMinutes && currentMinutes < endMinutes)
                    : (currentMinutes >= startMinutes || currentMinutes < endMinutes);

                if (inRange) {
                    matchedValue = val;
                    return false;
                }
            });

            return matchedValue;
        }

        function syncManualAttendanceFields() {
            var $form = $('#formModal .attendance-form');
            if ($form.data('mode') !== 'create') {
                return;
            }

            var matchedShift = detectShiftFromTime($form.find('#time').val());
            if (matchedShift) {
                $form.find('#shift').val(matchedShift);
            }

            var employeeId = $form.find('#employee_id').val();
            var selectedDate = $form.find('#date').val();
            var today = String($form.data('today') || '');
            var nextTypes = $form.data('next-types') || {};

            if (employeeId && selectedDate && selectedDate === today) {
                var nextType = nextTypes[employeeId] || 'Entrada';
                $form.find('#type_display').val(nextType + ' (Automático)');
            } else {
                $form.find('#type_display').val('Automático (Entrada/Salida)');
            }
        }

        $(document).on('change', '#formModal .attendance-form[data-mode="create"] #employee_id, #formModal .attendance-form[data-mode="create"] #time, #formModal .attendance-form[data-mode="create"] #date', function() {
            syncManualAttendanceFields();
        });

        $('#btnNuevo').on('click', function() {
            $.ajax({
                url: "{{ route('admin.attendances.create') }}",
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Registro Manual de Asistencia');
                    $('#formModal .modal-body').html(response);
                    syncManualAttendanceFields();
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $(document).on('click', '.btnEditar', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('admin.attendances.edit', ['attendance' => ':id']) }}".replace(':id', id),
                type: 'GET',
                success: function(response) {
                    $('#formModalLabel').text('Editar Asistencia');
                    $('#formModal .modal-body').html(response);
                    $('#formModal').modal('show');
                    if (typeof window.initRsuEmployeeSelect === 'function') {
                        window.initRsuEmployeeSelect($('#formModal'));
                    }
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                }
            });
        });

        $('#formModal').on('hidden.bs.modal', function() {
            if (typeof window.destroyRsuEmployeeSelect === 'function') {
                window.destroyRsuEmployeeSelect($(this));
            }
        });

        $(document).on('submit', '#formModal .frmAttendance', function(e) {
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
                    attendancesTable.ajax.reload(null, false);
                    Swal.fire('Proceso exitoso', response.message, 'success');
                },
                error: function(err) {
                    Swal.fire({ title: 'Ocurrió un error', text: mensajeError(err), icon: 'error' });
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        $(document).on('click', '.btnEliminar', function() {
            var id = $(this).data('id');
            Swal.fire({
                title: '¿Está seguro?',
                text: 'Se eliminará este registro de asistencia.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then(function(result) {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('admin/attendances') }}/" + id,
                        type: 'POST',
                        data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                        success: function(response) {
                            attendancesTable.ajax.reload(null, false);
                            Swal.fire('Eliminado', response.message, 'success');
                        },
                        error: function(err) {
                            Swal.fire({ title: 'Error', text: mensajeError(err), icon: 'error' });
                        }
                    });
                }
            });
        });

        // Recarga asíncrona manual
        $('#btnRecargar').on('click', function() {
            var btn = $(this);
            btn.prop('disabled', true);
            
            attendancesTable.ajax.reload(function() {
                btn.prop('disabled', false);
            }, false);
        });

        // Ejecutar búsqueda al enviar el formulario
        $('#filterForm').on('submit', function(e) {
            e.preventDefault();
            attendancesTable.ajax.reload();
        });

        // Limpiar los filtros y restaurar al día actual
        $('#btnLimpiar').on('click', function() {
            var today = "{{ \Carbon\Carbon::now('America/Lima')->format('Y-m-d') }}";
            $('#start_date').val(today);
            $('#end_date').val(today);
            $('#employee_search').val('');
            attendancesTable.ajax.reload();
        });

    </script>
@stop