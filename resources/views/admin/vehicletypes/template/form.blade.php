<div class="row g-3 brand-form align-items-stretch">
    <div class="col-md-7">
        <div class="form-group mb-3">
            {!! Form::label('name', 'Nombre del tipo') !!}
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => 'Ejemplo SUV, Sedán...',
                'required',
                'id' => 'typeName',
            ]) !!}
        </div>
        <div class="form-group mb-0">
            {!! Form::label('description', 'Descripción') !!}
            {!! Form::textarea('description', null, [
                'class' => 'form-control',
                'placeholder' => 'Descripción del tipo de vehículo',
                'rows' => 5,
                'id' => 'typeDescription',
            ]) !!}
        </div>
    </div>
    <div class="col-md-5">
        <div class="brand-preview has-logo">
            <span class="brand-preview-label">Vista previa</span>
            <div class="type-preview-mark">
                <i class="bi bi-truck-flatbed"></i>
            </div>
            <span id="typePreviewName" class="brand-preview-name">{{ isset($vehicleType) ? $vehicleType->name : 'Nuevo tipo' }}</span>
            <span id="typePreviewDescription" class="type-preview-description">{{ isset($vehicleType) && $vehicleType->description ? $vehicleType->description : 'Escriba el nombre y la descripción.' }}</span>
        </div>
    </div>
</div>
