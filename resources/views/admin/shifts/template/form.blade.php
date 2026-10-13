<div class="row g-3">
    <div class="col-12">
        {!! Form::label('name', 'Nombre del Turno *') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => 'Ingrese el nombre del turno', 'required']) !!}
        <small class="text-muted">Ejemplo: Turno Mañana, Turno Tarde, Turno Noche</small>
    </div>
    <div class="col-md-6">
        {!! Form::label('start_time', 'Hora de Inicio *') !!}
        {!! Form::time('start_time', isset($shift) ? substr($shift->start_time, 0, 5) : null, ['class' => 'form-control', 'required']) !!}
        <small class="text-muted">Formato de 24 horas</small>
    </div>
    <div class="col-md-6">
        {!! Form::label('end_time', 'Hora de Término *') !!}
        {!! Form::time('end_time', isset($shift) ? substr($shift->end_time, 0, 5) : null, ['class' => 'form-control', 'required']) !!}
        <small class="text-muted">Formato de 24 horas</small>
    </div>
    <div class="col-12">
        {!! Form::label('description', 'Descripción') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 500, 'placeholder' => 'Ingrese una descripción (opcional)']) !!}
    </div>
    <div class="col-12">
        <div class="alert alert-info mb-0"><strong>Nota:</strong> Configure los horarios de entrada y salida para este turno.</div>
    </div>
</div>
