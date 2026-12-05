<form action="{{ route('admin.schedules.modify.update', $schedule) }}" method="POST" class="frmSchedule">
    @csrf
    @method('PUT')

    <div class="schedule-modify" data-bootstrap="{{ json_encode($bootstrap) }}">
        <div class="schedule-group-preview mb-3">
            <div class="row g-2 small">
                <div class="col-md-3"><strong>Fecha:</strong> {{ $schedule->schedule_date->format('d/m/Y') }}</div>
                <div class="col-md-3"><strong>Grupo:</strong> {{ $schedule->staffGroup?->name ?? '—' }}</div>
                <div class="col-md-3"><strong>Zona:</strong> {{ $schedule->zone?->name ?? '—' }}</div>
                <div class="col-md-3"><strong>Estado:</strong> {{ $schedule->status }}</div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold" for="modify_shift_id">Turno *</label>
                <select name="shift_id" id="modify_shift_id" class="form-select" required>
                    @foreach ($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected($shift->id === $schedule->shift_id)>
                            {{ $shift->name }} ({{ substr((string) $shift->start_time, 0, 5) }} - {{ substr((string) $shift->end_time, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold" for="modify_vehicle_id">Vehículo *</label>
                <select name="vehicle_id" id="modify_vehicle_id" class="form-select" required>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" data-capacity="{{ $vehicle->occupant_capacity }}" @selected($vehicle->id === $schedule->vehicle_id)>
                            {{ $vehicle->code }} - {{ $vehicle->name }} (capacidad {{ $vehicle->occupant_capacity }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-5">
                <h6 class="fw-bold mb-2">Conductor *</h6>
                <div id="modifyDriverPicker"></div>
                <input type="hidden" name="driver_employee_id" id="modify_driver_employee_id" value="{{ $schedule->driver_employee_id }}">
            </div>
            <div class="col-md-7">
                <h6 class="fw-bold mb-2">Ayudantes * <small class="text-muted fw-normal" id="modifyHelperCounter"></small></h6>
                <div id="modifyHelpersPicker"></div>
                <div id="modifyHelperInputs"></div>
            </div>
        </div>

        <hr>

        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label fw-semibold" for="modify_change_reason_id">Motivo del cambio *</label>
                <select name="change_reason_id" id="modify_change_reason_id" class="form-select" required>
                    <option value="">Seleccione un motivo...</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label fw-semibold" for="modify_reason_detail">Detalle del motivo</label>
                <textarea name="reason_detail" id="modify_reason_detail" class="form-control" rows="2" maxlength="500" placeholder="Explique brevemente el cambio..."></textarea>
            </div>
        </div>

        <div id="modifyAvailabilityAlert" class="mt-3 d-none"></div>
        <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> Al guardar, la programación cambiará su estado a <strong>Reprogramado</strong> y el cambio quedará en el historial.</p>
    </div>

    <div class="d-flex justify-content-end flex-wrap gap-2 mt-4 pt-3 border-top">
        <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
        <button type="submit" class="btn btn-primary" id="btnSaveSchedule"><i class="bi bi-floppy-fill"></i> Guardar cambios</button>
    </div>
</form>
