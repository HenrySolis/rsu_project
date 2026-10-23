@php
    $isEdit = isset($staffGroup);
    $selectedWeekdays = $selectedWeekdays ?? old('weekdays', []);
@endphp

<div class="staff-group-form">
    <div class="row g-3">
        <div class="col-md-6">
            {!! Form::label('name', 'Nombre del Grupo *', ['class' => 'form-label fw-semibold']) !!}
            {!! Form::text('name', $isEdit ? $staffGroup->name : null, [
                'class' => 'form-control',
                'maxlength' => 120,
                'placeholder' => 'Grupo A',
                'required',
                'autofocus',
            ]) !!}
        </div>
        <div class="col-md-6">
            {!! Form::label('shift_id', 'Turno *', ['class' => 'form-label fw-semibold']) !!}
            {!! Form::select(
                'shift_id',
                ['' => 'Seleccione un turno'] + $shifts->pluck('name', 'id')->all(),
                $isEdit ? $staffGroup->shift_id : null,
                ['class' => 'form-select', 'required']
            ) !!}
        </div>
        <div class="col-md-6">
            {!! Form::label('zone_id', 'Zona *', ['class' => 'form-label fw-semibold']) !!}
            {!! Form::select(
                'zone_id',
                ['' => 'Seleccione una zona'] + $zones->pluck('name', 'id')->all(),
                $isEdit ? $staffGroup->zone_id : null,
                ['class' => 'form-select', 'required']
            ) !!}
        </div>
        <div class="col-md-6">
            {!! Form::label('vehicle_id', 'Vehículo *', ['class' => 'form-label fw-semibold']) !!}
            <select name="vehicle_id" id="staff_group_vehicle_id" class="form-select" required>
                <option value="">Seleccione un vehículo</option>
                @foreach ($vehicles as $vehicle)
                    @php
                        $vehicleLabel = $vehicle->code.' - '.$vehicle->name.' (Capacidad: '.(int) $vehicle->occupant_capacity.')';
                    @endphp
                    <option
                        value="{{ $vehicle->id }}"
                        data-capacity="{{ (int) $vehicle->occupant_capacity }}"
                        @selected($isEdit && (int) $staffGroup->vehicle_id === (int) $vehicle->id)
                    >{{ $vehicleLabel }}</option>
                @endforeach
            </select>
            <div id="staffGroupVehicleCapacityHint" class="form-text text-primary fw-semibold mt-1">
                Seleccione un vehículo para ver la capacidad de personal.
            </div>
        </div>
    </div>

    <div class="staff-group-section mt-4">
        <h6 class="fw-bold mb-1">Días de trabajo</h6>
        <p class="text-muted small mb-3">Seleccione los días disponibles para este grupo</p>
        <div class="row g-2 staff-group-days-grid">
            @foreach ($weekdayFormLabels as $dayValue => $dayLabel)
                <div class="col-md-4 col-sm-6">
                    <div class="form-check staff-group-day-option">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="weekdays[]"
                            id="weekday_{{ $dayValue }}"
                            value="{{ $dayValue }}"
                            @checked(in_array($dayValue, array_map('intval', (array) $selectedWeekdays), true))
                        >
                        <label class="form-check-label" for="weekday_{{ $dayValue }}">{{ $dayLabel }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="staff-group-section-divider my-4"></div>
    <p class="text-muted small mb-3">
        <i class="bi bi-info-circle"></i> Asigne conductor y ayudantes. Los datos se usarán como plantilla al crear programaciones.
    </p>

    <div class="staff-group-section mb-4">
        <h6 class="fw-bold mb-2">Conductor</h6>
        <div class="staff-group-search-wrap">
            <input
                type="text"
                class="form-control"
                id="staffGroupDriverSearch"
                autocomplete="off"
                placeholder="Escriba nombre, apellido o DNI para buscar conductores..."
            >
            <div class="staff-group-search-results d-none" id="staffGroupDriverResults"></div>
        </div>
        <input type="hidden" name="driver_employee_id" id="driver_employee_id" value="{{ $isEdit ? $staffGroup->driver_employee_id : '' }}">
        <div class="staff-group-worker-selected d-none mt-2" id="staffGroupDriverSelected"></div>
    </div>

    <div class="staff-group-section">
        <h6 class="fw-bold mb-3">Ayudantes</h6>
        <div class="row g-3" id="staffGroupHelperSlots"></div>
    </div>

    <div class="row g-3 mt-2">
        <div class="col-md-6">
            {!! Form::label('status', 'Estado *', ['class' => 'form-label fw-semibold']) !!}
            {!! Form::select('status', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], $isEdit ? $staffGroup->status : 'Activo', [
                'class' => 'form-select',
                'required',
            ]) !!}
        </div>
    </div>
</div>
