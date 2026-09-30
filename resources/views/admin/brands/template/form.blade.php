@php
    $logoSrc = isset($brand) && ! empty($brand->logo) ? $brand->logo : asset('images/no-logo.svg');
    $logoName = isset($brand) && ! empty($brand->logo) ? 'Logo actual' : 'Sin archivo seleccionado';
    $hasLogo = isset($brand) && ! empty($brand->logo);
@endphp

<div class="row g-3 brand-form align-items-stretch">
    <div class="col-md-7">
        <div class="form-group mb-3">
            {!! Form::label('name', 'Nombre') !!}
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => 'Ejemplo Hyundai, Kia...',
                'required',
            ]) !!}
        </div>
        <div class="form-group mb-3">
            {!! Form::label('description', 'Descripción') !!}
            {!! Form::textarea('description', null, [
                'class' => 'form-control',
                'placeholder' => 'Descripción de la marca',
                'rows' => 4,
            ]) !!}
        </div>
        <div class="form-group mb-0">
            {!! Form::label('logo', 'Logo') !!}
            {!! Form::file('logo', ['class' => 'form-control', 'accept' => 'image/*,.svg', 'id' => 'logo']) !!}
        </div>
    </div>
    <div class="col-md-5 brand-preview-col">
        <div class="brand-preview {{ $hasLogo ? 'has-logo' : '' }}">
            <span class="brand-preview-label">Vista previa</span>
            <div class="brand-preview-frame">
                <img id="logoPreview" src="{{ $logoSrc }}" alt="Vista previa del logo"
                    style="display:block;width:100%;height:144px;max-width:100%;max-height:144px;object-fit:contain;">
            </div>
            <span id="logoFileName" class="brand-preview-name">{{ $logoName }}</span>
        </div>
    </div>
</div>
