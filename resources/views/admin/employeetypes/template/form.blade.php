<div class="row g-3 employee-type-form align-items-stretch">
    <div class="col-md-12">
        <div class="form-group mb-3">
            {!! Form::label('name', 'Nombre') !!}
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => 'Ejemplo Conductor, Ayudante...',
                'required',
            ]) !!}
        </div>
        <div class="form-group mb-0">
            {!! Form::label('description', 'Descripción') !!}
            {!! Form::textarea('description', null, [
                'class' => 'form-control',
                'placeholder' => 'Descripción del tipo de personal (opcional)',
                'rows' => 4,
            ]) !!}
        </div>
    </div>
</div>