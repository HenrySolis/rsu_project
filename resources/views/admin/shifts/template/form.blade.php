<div class="row g-3">
    <div class="col-12">
        {!! Form::label('name', 'Nombre del turno *') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => 'Ej. Mañana, Tarde o Noche', 'required', 'autofocus']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('start_time', 'Hora de inicio *') !!}
        {!! Form::time('start_time', isset($shift) ? substr($shift->start_time, 0, 5) : null, ['class' => 'form-control', 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('end_time', 'Hora de término *') !!}
        {!! Form::time('end_time', isset($shift) ? substr($shift->end_time, 0, 5) : null, ['class' => 'form-control', 'required']) !!}
        <small class="text-muted">Formato de 24 horas. Se permiten turnos que terminan al día siguiente.</small>
    </div>
    <div class="col-12">
        {!! Form::label('description', 'Descripción') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000, 'placeholder' => 'Descripción opcional del turno']) !!}
    </div>
</div>
