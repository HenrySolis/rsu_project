@php $bootstrap = compact('reasons','zones','shifts','vehicles','employees','changeTypes'); @endphp
{!! Form::open(['route' => 'admin.schedule-changes.store', 'class' => 'frmBulkChange', 'id' => 'frmBulkChange']) !!}
<div class="bulk-change-form" data-bootstrap="{{ json_encode($bootstrap) }}">
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Fecha de Inicio *</label><input type="date" name="start_date" class="form-control" required value="{{ now()->startOfMonth()->format('Y-m-d') }}"></div>
        <div class="col-md-6"><label class="form-label">Fecha de Fin *</label><input type="date" name="end_date" class="form-control" required value="{{ now()->endOfMonth()->format('Y-m-d') }}"></div>
        <div class="col-12">
            <label class="form-label">Zonas (Opcional)</label>
            <select name="zone_ids[]" class="form-select" multiple size="4">
                @foreach ($zones as $zone)
                    <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">Dejar vacío para aplicar a todas las zonas</small>
        </div>
        <div class="col-md-6">
            <label class="form-label">Tipo de Cambio *</label>
            <select name="change_type" id="bulkChangeType" class="form-select" required>
                @foreach ($changeTypes as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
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
