<div class="row g-3 attendance-form">
    <div class="col-md-12 mb-3">
        {!! Form::label('employee_id', 'Empleado *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-control', 'placeholder' => 'Buscar por nombre, apellido o DNI...', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('date', 'Fecha *') !!}
        {!! Form::date('date', isset($attendance) ? $attendance->date->format('Y-m-d') : \Carbon\Carbon::now()->format('Y-m-d'), ['class' => 'form-control', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('time', 'Hora *') !!}
        {!! Form::time('time', isset($attendance) ? \Carbon\Carbon::parse($attendance->time)->format('H:i') : \Carbon\Carbon::now()->format('H:i'), ['class' => 'form-control', 'required']) !!}
    </div>

    <div class="col-md-4 mb-3">
        {!! Form::label('shift', 'Turno *') !!}
        {!! Form::select('shift', [
            'Mañana (06:00 - 14:00)' => 'Mañana (06:00 - 14:00)',
            'Tarde (14:00 - 22:00)' => 'Tarde (14:00 - 22:00)',
            'Noche (22:00 - 06:00)' => 'Noche (22:00 - 06:00)'
        ], null, ['class' => 'form-control', 'placeholder' => 'Seleccione...', 'required']) !!}
    </div>

    @if(isset($attendance))
        <div class="col-md-6 mb-3">
            {!! Form::label('type', 'Tipo *') !!}
            {!! Form::select('type', ['Entrada' => 'Entrada', 'Salida' => 'Salida'], null, ['class' => 'form-control', 'required']) !!}
        </div>
    @else
        <div class="col-md-6 mb-3">
            {!! Form::label('type', 'Tipo *') !!}
            {!! Form::text('type_display', 'Automático (Entrada/Salida)', ['class' => 'form-control bg-light', 'disabled']) !!}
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