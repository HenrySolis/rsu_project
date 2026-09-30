@php
    $selectedBrand = isset($brandModel) ? $brands->firstWhere('id', $brandModel->brand_id) : null;
    $previewLogo = ! empty($selectedBrand?->logo) ? $selectedBrand->logo : asset('images/no-logo.svg');
    $previewName = $selectedBrand->name ?? 'Seleccione una marca';
@endphp

<div class="row g-3 brand-form align-items-stretch">
    <div class="col-md-7">
        <div class="form-group mb-3">
            {!! Form::label('brand_id', 'Marca') !!}
            {!! Form::select('brand_id', $brands->pluck('name', 'id'), null, [
                'class' => 'form-control',
                'placeholder' => 'Seleccione una marca',
                'required',
                'id' => 'brand_id',
            ]) !!}
        </div>
        <div class="form-group mb-3">
            {!! Form::label('name', 'Nombre del modelo') !!}
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => 'Ejemplo Corolla, Tucson...',
                'required',
            ]) !!}
        </div>
        <div class="form-group mb-0">
            {!! Form::label('description', 'Descripción') !!}
            {!! Form::textarea('description', null, [
                'class' => 'form-control',
                'placeholder' => 'Descripción del modelo',
                'rows' => 4,
            ]) !!}
        </div>
    </div>
    <div class="col-md-5">
        <div class="brand-preview has-logo">
            <span class="brand-preview-label">Marca</span>
            <div class="brand-preview-frame">
                <img id="brandPreview" src="{{ $previewLogo }}" alt="Logo de la marca">
            </div>
            <span id="brandPreviewName" class="brand-preview-name">{{ $previewName }}</span>
        </div>
    </div>
</div>
<div id="brandOptions" hidden>{!! $brands->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->name, 'logo' => $brand->logo ?: asset('images/no-logo.svg')])->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</div>
