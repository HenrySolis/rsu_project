@php
    $isEdit = isset($attendance);
    $nowLima = \Carbon\Carbon::now('America/Lima');
@endphp

<div class="row g-3 attendance-form"
    data-mode="{{ $isEdit ? 'edit' : 'create' }}"
    @if(!$isEdit)
        data-today="{{ $today ?? $nowLima->toDateString() }}"
        data-next-types='@json($lastMarksToday ?? [])'
    @endif
>
    @if(!empty($editBlockedReason))
        <div class="col-md-12">
            <div class="alert alert-warning mb-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $editBlockedReason }}
            </div>
        </div>
    @endif

    <div class="col-md-12 mb-3">
        {!! Form::label('employee_id', 'Empleado *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-control', 'id' => 'employee_id', 'placeholder' => 'Buscar por nombre, apellido o DNI...', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('date', 'Fecha *') !!}
        {!! Form::date('date', $isEdit ? $attendance->date->format('Y-m-d') : ($today ?? $nowLima->format('Y-m-d')), ['class' => 'form-control', 'id' => 'date', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('time', 'Hora *') !!}
        {!! Form::time('time', $isEdit ? \Carbon\Carbon::parse($attendance->time)->format('H:i') : $nowLima->format('H:i'), ['class' => 'form-control', 'id' => 'time', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('shift', 'Turno *') !!}
        @php
            $currentShiftValue = $isEdit ? ($selectedShift ?? $attendance->shift) : ($defaultShift ?? null);
        @endphp
        <select name="shift" id="shift" class="form-control" required>
            <option value="">Seleccione...</option>
            @foreach(($shiftOptions ?? []) as $option)
                <option value="{{ $option['value'] }}"
                    @if(!empty($option['start'])) data-start="{{ $option['start'] }}" @endif
                    @if(!empty($option['end'])) data-end="{{ $option['end'] }}" @endif
                    @selected($currentShiftValue === $option['value'])>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
        @if(collect($shiftOptions ?? [])->isEmpty())
            <small class="text-danger" style="font-size: 11px;">No hay turnos registrados en el módulo de Turnos.</small>
        @endif
    </div>

    @if($isEdit)
        <div class="col-md-6 mb-3">
            {!! Form::label('type', 'Tipo *') !!}
            {!! Form::select('type', ['Entrada' => 'Entrada', 'Salida' => 'Salida'], null, ['class' => 'form-control', 'id' => 'type', 'required']) !!}
        </div>
    @else
        <div class="col-md-6 mb-3">
            {!! Form::label('type', 'Tipo *') !!}
            {!! Form::text('type_display', 'Automático (Entrada/Salida)', ['class' => 'form-control bg-light', 'id' => 'type_display', 'disabled']) !!}
            <small class="text-muted" style="font-size: 11px;">Se calculará automáticamente según marcaciones previas del día.</small>
        </div>
    @endif

    <div class="col-md-6 mb-3">
        {!! Form::label('status', 'Estado *') !!}
        {!! Form::select('status', ['Presente' => 'Presente', 'Ausente' => 'Ausente'], null, ['class' => 'form-control', 'required']) !!}
    </div>

    <div class="col-md-12 mb-3">
        {!! Form::label('notes', 'Notas adicionales') !!}
        {!! Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Agregue notas u observaciones sobre la asistencia...']) !!}
    </div>
</div>