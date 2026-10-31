<div class="mb-3">
    {!! Form::label('name', 'Nombre *') !!}
    {!! Form::text('name', null, ['class' => 'form-control', 'placeholder' => 'Nombre del motivo', 'required', 'maxlength' => 120]) !!}
</div>
<div class="mb-3">
    {!! Form::label('description', 'Descripción') !!}
    {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Agregue una descripción']) !!}
</div>
