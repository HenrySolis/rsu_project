@php
    $helperIds = $schedule->helpers->pluck('id')->all();
@endphp

{!! Form::model($schedule, ['route' => ['admin.schedules.dashboard.editor.update', $schedule], 'method' => 'PUT', 'class' => 'frmScheduleEditor']) !!}
<div class="row g-3">
    <div class="col-md-6">
        <div class="card border-primary mb-0">
            <div class="card-header bg-primary text-white"><i class="bi bi-clock"></i> Cambio de Turno</div>
            <div class="card-body">
                <label class="form-label">Turno Actual</label>
                <input type="text" class="form-control mb-2" value="{{ $schedule->shift?->name }}" disabled>
                <label class="form-label">Nuevo Turno *</label>
                <select name="shift_id" class="form-select" required>
                    @foreach ($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected($schedule->shift_id === $shift->id)>
                            {{ $shift->name }} ({{ substr($shift->start_time, 0, 8) }} - {{ substr($shift->end_time, 0, 8) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-success mb-0">
            <div class="card-header bg-success text-white"><i class="bi bi-truck"></i> Cambio de Vehículo</div>
            <div class="card-body">
                <label class="form-label">Vehículo Actual</label>
                <input type="text" class="form-control mb-2" value="{{ $schedule->vehicle?->code }} - {{ $schedule->vehicle?->name }}" disabled>
                <label class="form-label">Nuevo Vehículo *</label>
                <select name="vehicle_id" class="form-select" required>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected($schedule->vehicle_id === $vehicle->id)>
                            {{ $vehicle->code }} - {{ $vehicle->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card border-info mb-0">
            <div class="card-header bg-info text-white"><i class="bi bi-people"></i> Cambio de Personal</div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Conductor actual</label>
                    <input type="text" class="form-control mb-2" value="{{ trim($schedule->driver?->names.' '.$schedule->driver?->last_names) }} (conductor)" disabled>
                    <label class="form-label">Nuevo conductor *</label>
                    <select name="driver_employee_id" class="form-select" required>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($schedule->driver_employee_id === $employee->id)>
                                {{ trim($employee->names.' '.$employee->last_names) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @for ($i = 0; $i < 2; $i++)
                    <div class="col-md-4">
                        <label class="form-label">Ayudante {{ $i + 1 }}</label>
                        @php $currentHelper = $schedule->helpers[$i] ?? null; @endphp
                        <input type="text" class="form-control mb-2" value="{{ $currentHelper ? trim($currentHelper->names.' '.$currentHelper->last_names).' (ayudante)' : '—' }}" disabled>
                        <label class="form-label">Nuevo ayudante</label>
                        <select name="helper_ids[]" class="form-select">
                            <option value="">— Sin asignar —</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected(($helperIds[$i] ?? null) === $employee->id)>
                                    {{ trim($employee->names.' '.$employee->last_names) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endfor
            </div>
        </div>
    </div>
</div>
<div class="d-flex justify-content-end gap-2 mt-3">
    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Cancelar</button>
    @can('scheduling.edit')
    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar cambios</button>
    @endcan
</div>
{!! Form::close() !!}
