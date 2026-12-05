@extends('adminlte::page')

@section('title', 'Proyecto RSU - Programación Masiva')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0"><i class="bi bi-calendar2-range"></i> Programación Masiva</h4>
        <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver a la lista</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="bulkFilters" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="bulkStart">Fecha de inicio *</label>
                    <input type="date" id="bulkStart" class="form-control" value="{{ $defaultStart }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="bulkEnd">Fecha de fin *</label>
                    <input type="date" id="bulkEnd" class="form-control" value="{{ $defaultEnd }}" required>
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary w-100" id="btnLoadGroups"><i class="bi bi-search"></i> Cargar grupos</button>
                </div>
            </form>
            <div id="bulkHolidays" class="mt-3 d-none"></div>
            <div id="bulkClientFilters" class="mt-3 d-none">
                <hr>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Turnos <small class="text-muted fw-normal">(sin marcar = todos)</small></label>
                        <div id="bulkShiftChips" class="d-flex flex-wrap gap-2"></div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Zonas <small class="text-muted fw-normal">(sin marcar = todas)</small></label>
                        <div id="bulkZoneChips" class="d-flex flex-wrap gap-2"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="bulkSearch">Buscar grupo</label>
                        <input type="text" id="bulkSearch" class="form-control form-control-sm" placeholder="Nombre, vehículo o conductor...">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="bulkValidationPanel" class="d-none mb-3"></div>

    <div class="card d-none" id="bulkGroupsCard">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong id="bulkGroupsTitle">Grupos a programar</strong>
                <span class="badge bg-primary ms-2" id="bulkSelectedCount">0 seleccionados</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary" id="btnBulkValidate"><i class="bi bi-check2-circle"></i> Validar disponibilidad</button>
                <button type="button" class="btn btn-success" id="btnBulkSave" disabled><i class="bi bi-floppy-fill"></i> Generar programación</button>
            </div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:40px"><input type="checkbox" class="form-check-input" id="bulkSelectAll" title="Seleccionar / quitar todos los visibles"></th>
                        <th>Grupo</th>
                        <th>Zona</th>
                        <th>Turno</th>
                        <th>Vehículo</th>
                        <th class="text-center">Días a programar</th>
                        <th>Conductor</th>
                        <th>Ayudantes</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="bulkGroupsBody"></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="bulkPersonnelModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="bulkPersonnelTitle">Cambiar personal</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <h6 class="fw-bold">Conductor *</h6>
                            <div id="bulkDriverPicker"></div>
                        </div>
                        <div class="col-md-7">
                            <h6 class="fw-bold">Ayudantes * <small class="text-muted fw-normal" id="bulkHelperCounter"></small></h6>
                            <div id="bulkHelpersPicker"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnBulkPersonnelApply"><i class="bi bi-check-lg"></i> Aplicar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('css/rsu-admin-shell.css') }}">
    <style>
        .bulk-row-error { background-color: #fff5f5 !important; }
        .bulk-row-ok { background-color: #f3fbf5 !important; }
        .bulk-row-skipped { opacity: .65; }
        .bulk-chip { cursor: pointer; user-select: none; }
        .bulk-chip input { margin-right: .35rem; }
        .bulk-helpers-box { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: .3rem .5rem; font-size: .85rem; }
    </style>
@stop

@section('js')
    <script src="{{ asset('js/rsu-employee-picker.js') }}?v={{ filemtime(public_path('js/rsu-employee-picker.js')) }}"></script>
    <script>
        window.BULK_CONFIG = {
            groupsUrl: @json(route('admin.schedules.bulk.groups')),
            validateUrl: @json(route('admin.schedules.bulk.validate')),
            storeUrl: @json(route('admin.schedules.bulk.store')),
            searchUrl: @json(route('admin.staff-groups.employees.search')),
            indexUrl: @json(route('admin.schedules.index')),
            csrf: @json(csrf_token())
        };
    </script>
    <script src="{{ asset('js/schedule-bulk.js') }}?v={{ filemtime(public_path('js/schedule-bulk.js')) }}"></script>
@stop
