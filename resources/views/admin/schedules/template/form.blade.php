@php
    $isEdit = isset($schedule);
    $bootstrap = $formBootstrap;
    $selectedWeekdays = $bootstrap['selectedWeekdays'] ?? [];
@endphp

<div class="schedule-form" data-bootstrap="{{ json_encode($bootstrap) }}">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="schedule_start_date">Fecha de inicio *</label>
            <input type="date" name="start_date" id="schedule_start_date" class="form-control" value="{{ $bootstrap['startDate'] }}" required @disabled($isEdit)>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="schedule_end_date">Fecha de fin *</label>
            <input type="date" name="end_date" id="schedule_end_date" class="form-control" value="{{ $bootstrap['endDate'] }}" required @disabled($isEdit)>
        </div>
        <div class="col-md-4">
            <button type="button" class="btn btn-outline-primary w-100" id="btnValidateAvailability">
                <i class="bi bi-check2-circle"></i> Validar disponibilidad
            </button>
        </div>
    </div>

    <div class="mt-3">
        <label class="form-label fw-semibold" for="staff_group_search">Grupo de Personal *</label>
        <div class="staff-group-search-wrap">
            <input type="text" class="form-control" id="staff_group_search" autocomplete="off" placeholder="Busque por nombre, zona o turno">
            <div class="staff-group-search-results d-none" id="staffGroupPickerResults"></div>
        </div>
        <input type="hidden" name="staff_group_id" id="staff_group_id" value="{{ $isEdit ? $schedule->staff_group_id : '' }}">
        <div id="staffGroupSelectedTag" class="mt-2"></div>
        <small class="text-muted">Busque por nombre, zona o turno</small>
    </div>

    <div id="scheduleValidationAlert" class="mt-3 d-none"></div>

    <div id="scheduleGroupPreview" class="schedule-group-preview mt-3 d-none">
        <div class="row g-2 small">
            <div class="col-md-3"><strong>Grupo:</strong> <span data-field="name">—</span></div>
            <div class="col-md-3"><strong>Zona:</strong> <span data-field="zone">—</span></div>
            <div class="col-md-3"><strong>Turno:</strong> <span data-field="shift">—</span></div>
            <div class="col-md-3"><strong>Vehículo:</strong> <span data-field="vehicle">—</span></div>
        </div>
    </div>

    <input type="hidden" name="shift_id" id="schedule_shift_id" value="{{ $bootstrap['shiftId'] ?? '' }}">
    <input type="hidden" name="zone_id" id="schedule_zone_id" value="{{ $bootstrap['zoneId'] ?? '' }}">
    <input type="hidden" name="vehicle_id" id="schedule_vehicle_id" value="{{ $bootstrap['vehicleId'] ?? '' }}">

    <div class="row g-3 mt-2">
        <div class="col-md-4">
            <h6 class="fw-bold mb-2">Conductor *</h6>
            <label class="form-label" for="scheduleDriverSearch">Conductor 1 *</label>
            <div class="staff-group-search-wrap">
                <input type="text" class="form-control" id="scheduleDriverSearch" autocomplete="off" placeholder="Buscar conductor...">
                <div class="staff-group-search-results d-none" id="scheduleDriverResults"></div>
            </div>
            <input type="hidden" name="driver_employee_id" id="driver_employee_id" value="{{ $isEdit ? $schedule->driver_employee_id : '' }}">
            <div class="staff-group-worker-selected d-none mt-2" id="scheduleDriverSelected"></div>
        </div>
        <div class="col-md-8">
            <h6 class="fw-bold mb-2">Ayudantes *</h6>
            <div class="row g-3" id="scheduleHelperSlots"></div>
        </div>
    </div>

    <div class="staff-group-section mt-4">
        <label class="form-label fw-semibold d-block">Días de trabajo *</label>
        <div class="row g-2 staff-group-days-grid">
            @foreach ($weekdayFormLabels as $dayValue => $dayLabel)
                <div class="col-md-4 col-sm-6">
                    <div class="form-check staff-group-day-option">
                        <input class="form-check-input schedule-weekday" type="checkbox" name="weekdays[]" id="schedule_weekday_{{ $dayValue }}" value="{{ $dayValue }}" @checked(in_array($dayValue, array_map('intval', (array) $selectedWeekdays), true))>
                        <label class="form-check-label" for="schedule_weekday_{{ $dayValue }}">{{ $dayLabel }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-3">
        <label class="form-label fw-semibold" for="schedule_observations">Observaciones</label>
        <textarea name="observations" id="schedule_observations" class="form-control" rows="3" placeholder="Observaciones adicionales...">{{ $bootstrap['observations'] ?? '' }}</textarea>
    </div>
</div>
