@php
    $selectedBrand = isset($vehicle) ? $brands->firstWhere('id', $vehicle->brand_id) : null;
    $selectedColor = isset($vehicle) ? $colors->firstWhere('id', $vehicle->color_id) : null;
    $firstPhoto = isset($vehicle) ? $vehicle->images->first() : null;
    $firstPhotoUrl = $firstPhoto
        ? (str_starts_with($firstPhoto->path, '/') ? $firstPhoto->path : asset($firstPhoto->path))
        : '';
@endphp

<div class="row g-3 brand-form align-items-stretch">
    <div class="col-md-8">
        <div class="row g-3">
            <div class="col-md-4">
                {!! Form::label('code', 'Código') !!}
                {!! Form::text('code', null, ['class' => 'form-control', 'placeholder' => 'VH-010', 'required', 'id' => 'vehicleCode']) !!}
            </div>
            <div class="col-md-5">
                {!! Form::label('name', 'Nombre') !!}
                {!! Form::text('name', null, ['class' => 'form-control', 'placeholder' => 'Corolla XEI', 'required', 'id' => 'vehicleName']) !!}
            </div>
            <div class="col-md-3">
                {!! Form::label('year', 'Año') !!}
                {!! Form::number('year', null, ['class' => 'form-control', 'min' => 1950, 'max' => 2100, 'required', 'id' => 'vehicleYear']) !!}
            </div>
            <div class="col-md-6">
                {!! Form::label('brand_id', 'Marca') !!}
                {!! Form::select('brand_id', $brands->pluck('name', 'id'), null, ['class' => 'form-control', 'placeholder' => 'Seleccione una marca', 'required', 'id' => 'brand_id']) !!}
            </div>
            <div class="col-md-6">
                {!! Form::label('model_id', 'Modelo') !!}
                {!! Form::select('model_id', $models->pluck('name', 'id'), null, ['class' => 'form-control', 'placeholder' => 'Seleccione un modelo', 'required', 'id' => 'model_id', 'data-selected' => isset($vehicle) ? $vehicle->model_id : '']) !!}
            </div>
            <div class="col-md-6">
                {!! Form::label('type_id', 'Tipo') !!}
                {!! Form::select('type_id', $types->pluck('name', 'id'), null, ['class' => 'form-control', 'placeholder' => 'Seleccione un tipo', 'required', 'id' => 'type_id']) !!}
            </div>
            <div class="col-md-6">
                {!! Form::label('color_id', 'Color') !!}
                {!! Form::select('color_id', $colors->pluck('name', 'id'), null, ['class' => 'form-control', 'placeholder' => 'Seleccione un color', 'required', 'id' => 'color_id']) !!}
            </div>
            <div class="col-md-3">
                {!! Form::label('load_capacity', 'Carga') !!}
                {!! Form::number('load_capacity', null, ['class' => 'form-control', 'min' => 0, 'required', 'id' => 'loadCapacity']) !!}
            </div>
            <div class="col-md-3">
                {!! Form::label('fuel_capacity', 'Combustible') !!}
                {!! Form::number('fuel_capacity', null, ['class' => 'form-control', 'min' => 0, 'required', 'id' => 'fuelCapacity']) !!}
            </div>
            <div class="col-md-3">
                {!! Form::label('compact_capacity', 'Compacta') !!}
                {!! Form::number('compact_capacity', null, ['class' => 'form-control', 'min' => 0, 'required', 'id' => 'compactCapacity']) !!}
            </div>
            <div class="col-md-3">
                {!! Form::label('occupant_capacity', 'Ocupantes') !!}
                {!! Form::number('occupant_capacity', null, ['class' => 'form-control', 'min' => 1, 'required', 'id' => 'occupantCapacity']) !!}
            </div>
            <div class="col-12">
                {!! Form::label('description', 'Descripción') !!}
                {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Descripción del vehículo', 'id' => 'vehicleDescription']) !!}
            </div>
            <div class="col-12">
                {!! Form::label('images', 'Imágenes del vehículo') !!}
                @can('vehicles.manage-images')
                    <input type="file" name="images[]" id="vehicleImages" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" multiple>
                    <small class="text-muted">Puede seleccionar varias imágenes. Cada una se guarda en la galería del vehículo.</small>
                @endcan
                <div id="vehicleGallery" class="vehicle-gallery" data-vehicle-id="{{ $vehicle->id ?? '' }}">
                    @if (isset($vehicle))
                        @foreach ($vehicle->images as $image)
                            <figure data-id="{{ $image->id }}">
                                <img src="{{ str_starts_with($image->path, '/') ? $image->path : asset($image->path) }}" alt="Imagen del vehículo">
                                @can('vehicles.manage-images')
                                    <button type="button" class="btn-remove-image btnEliminarImagen" data-id="{{ $image->id }}" aria-label="Quitar imagen">&times;</button>
                                @endcan
                            </figure>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="brand-preview">
            <span class="brand-preview-label">Fotos del vehículo</span>
            <div class="vehicle-photo-stage">
                <img id="vehiclePhotoPreview" src="{{ $firstPhotoUrl }}" alt="Foto del vehículo" @class(['d-none' => $firstPhotoUrl === ''])>
                <div id="vehiclePhotoEmpty" @class(['vehicle-photo-empty', 'd-none' => $firstPhotoUrl !== ''])>
                    <i class="bi bi-images"></i>
                    <span>Seleccione las fotos</span>
                </div>
            </div>
            <div id="vehiclePreviewThumbs" class="vehicle-preview-thumbs"></div>
            <span id="vehiclePreviewCode" class="vehicle-preview-code">{{ $vehicle->code ?? 'SIN CÓDIGO' }}</span>
            <span id="vehiclePreviewName" class="brand-preview-name">{{ $vehicle->name ?? 'Nuevo vehículo' }}</span>
            <span id="vehiclePreviewMeta" class="type-preview-description">{{ isset($vehicle) ? trim(($selectedBrand->name ?? '').' · '.($vehicle->year ?? '')) : 'Complete los datos' }}</span>
            <span class="vehicle-color-chip">
                <i id="vehicleColorSwatch" style="background: {{ $selectedColor->hex ?? '#e2e8f0' }}"></i>
                <span id="vehicleColorName">{{ $selectedColor->name ?? 'Sin color' }}</span>
            </span>
        </div>
    </div>
</div>
<div id="vehicleCatalog" hidden>{!! json_encode(['brands' => $brands->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->name, 'logo' => $brand->logo ?: asset('images/no-logo.svg')])->values(), 'models' => $models->map(fn ($model) => ['id' => $model->id, 'name' => $model->name, 'brand_id' => $model->brand_id])->values(), 'colors' => $colors->map(fn ($color) => ['id' => $color->id, 'name' => $color->name, 'hex' => $color->hex])->values()], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</div>
