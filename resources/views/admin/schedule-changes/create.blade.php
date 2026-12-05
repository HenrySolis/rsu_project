@php
    $contextUrl = route('admin.schedule-changes.create');
    $bootstrap = compact('reasons','zones','shifts','vehicles','employees','changeTypes','contextUrl');
@endphp
{!! Form::open(['route' => 'admin.schedule-changes.store', 'class' => 'frmBulkChange', 'id' => 'frmBulkChange']) !!}
<div class="bulk-change-form" data-bootstrap='@json($bootstrap)'>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="bulkStartDate">Fecha de Inicio *</label>
            <input type="date" name="start_date" id="bulkStartDate" class="form-control" required value="{{ now()->startOfMonth()->format('Y-m-d') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="bulkEndDate">Fecha de Fin *</label>
            <input type="date" name="end_date" id="bulkEndDate" class="form-control" required value="{{ now()->endOfMonth()->format('Y-m-d') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="bulkZoneSearch">Zonas (Opcional)</label>
            <div class="position-relative" id="bulkZonePicker">
                <div class="d-flex flex-wrap gap-1" id="bulkZoneTags"></div>
                <input type="text" id="bulkZoneSearch" class="form-control" style="border: 1px solid #ced4da; border-radius: .375rem;" autocomplete="off" placeholder="Buscar y agregar zonas (dejar vacío para aplicar a todas)...">
                <div class="list-group position-absolute start-0 w-100 shadow-sm d-none bg-white mt-1" id="bulkZoneResults" style="z-index: 1060; max-height: 200px; overflow-y: auto; border: 1px solid #ced4da; border-radius: .375rem;"></div>
                <div id="bulkZoneHiddenInputs"></div>
            </div>
            <small class="text-muted">Si no agrega etiquetas, el cambio se aplicará a todas las zonas.</small>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="bulkChangeType">Tipo de Cambio *</label>
            <select name="change_type" id="bulkChangeType" class="form-select" required>
                @foreach ($changeTypes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <div class="mt-2 d-none" id="bulkContextShiftWrap">
                <label class="form-label" for="bulkContextShift">Turno de programación (filtro de asistencia Req. 08)</label>
                <select id="bulkContextShift" class="form-select">
                    <option value="">Todos / Detectar automáticamente</option>
                    @foreach ($shifts as $shift)
                        <option value="{{ $shift->id }}">{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-6" id="bulkDynamicFields"></div>
        <div class="col-md-6">
            <label class="form-label">Motivo Predefinido *</label>
            <select name="change_reason_id" id="bulkReason" class="form-select" required>
                <option value="">Seleccione...</option>
                @foreach ($reasons as $reason)
                    <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Descripción Adicional (Opcional)</label>
            <input type="text" name="reason_detail" id="bulkReasonDetail" class="form-control" placeholder="Detalle adicional">
        </div>
        <div class="col-12">
            <label class="form-label">Descripción Completa del Cambio *</label>
            <textarea name="full_description" id="bulkFullDescription" class="form-control" rows="2" required readonly></textarea>
            <small class="text-muted">Se completa automáticamente con el motivo + detalle adicional</small>
        </div>
    </div>
</div>
<div class="d-flex justify-content-end gap-2 mt-3 pt-3 border-top">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
    <button type="button" class="btn btn-primary" id="btnBulkPreview"><i class="bi bi-floppy-fill"></i> Guardar</button>
</div>
{!! Form::close() !!}
