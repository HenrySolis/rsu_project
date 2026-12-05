<div class="row g-3">
    <div class="col-12">
        {!! Form::label('name', 'Nombre de la zona *') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 120, 'placeholder' => 'Nombre de la zona', 'required']) !!}
    </div>
    <div class="col-md-4">
        {!! Form::label('department', 'Departamento *') !!}
        {!! Form::select('department_id', $departments->pluck('name', 'id'), $departmentId ?? null, ['class' => 'form-select ubigeo-select', 'id' => 'department_id', 'placeholder' => 'Buscar departamento...', 'required']) !!}
    </div>
    <div class="col-md-4">
        {!! Form::label('province', 'Provincia *') !!}
        {!! Form::select('province_id', $provinces->pluck('name', 'id'), $provinceId ?? null, ['class' => 'form-select ubigeo-select', 'id' => 'province_id', 'placeholder' => 'Buscar provincia...', 'required', 'disabled' => $provinces->isEmpty()]) !!}
    </div>
    <div class="col-md-4">
        {!! Form::label('district', 'Distrito *') !!}
        {!! Form::select('district_id', $districts->pluck('name', 'id'), $districtId ?? null, ['class' => 'form-select ubigeo-select', 'id' => 'district_id', 'placeholder' => 'Buscar distrito...', 'required', 'disabled' => $districts->isEmpty()]) !!}
    </div>
    <div class="col-12">
        {!! Form::label('description', 'Descripción') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 2000, 'placeholder' => 'Descripción de la zona (opcional)']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('average_waste', 'Residuos promedio (kg/día) *') !!}
        {!! Form::number('average_waste', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01', 'placeholder' => 'Ej. 150.50', 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('status', 'Estado *') !!}
        {!! Form::select('status', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], isset($zone) ? $zone->status : 'Activo', ['class' => 'form-select', 'required']) !!}
    </div>
    <div class="col-12">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div>
                <h6 class="mb-0 fw-bold">Coordenadas del Perímetro *</h6>
                <small class="text-muted">Dibuja el polígono en el mapa o edita las coordenadas manualmente. Se requieren al menos 3 puntos.</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddCoordinate">
                <i class="bi bi-plus-lg"></i> Agregar coordenada
            </button>
        </div>
        <div id="coordinateRows" class="coordinate-rows">
            @forelse (($zone->coordinates ?? [[], [], []]) as $index => $coordinate)
                <div class="row g-2 align-items-center coordinate-row mb-2">
                    <div class="col-6">
                        <input type="number" step="any" min="-90" max="90" class="form-control coordinate-latitude" name="coordinates[{{ $index }}][latitude]" value="{{ $coordinate['latitude'] ?? '' }}" placeholder="Latitud" aria-label="Latitud {{ $index + 1 }}">
                    </div>
                    <div class="col-6 d-flex gap-2">
                        <input type="number" step="any" min="-180" max="180" class="form-control coordinate-longitude" name="coordinates[{{ $index }}][longitude]" value="{{ $coordinate['longitude'] ?? '' }}" placeholder="Longitud" aria-label="Longitud {{ $index + 1 }}">
                        <button type="button" class="btn btn-danger btnRemoveCoordinate" title="Eliminar coordenada" aria-label="Eliminar coordenada">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </div>
                </div>
            @empty
                @for ($index = 0; $index < 3; $index++)
                    <div class="row g-2 align-items-center coordinate-row mb-2">
                        <div class="col-6">
                            <input type="number" step="any" min="-90" max="90" class="form-control coordinate-latitude" name="coordinates[{{ $index }}][latitude]" placeholder="Latitud" aria-label="Latitud {{ $index + 1 }}">
                        </div>
                        <div class="col-6 d-flex gap-2">
                            <input type="number" step="any" min="-180" max="180" class="form-control coordinate-longitude" name="coordinates[{{ $index }}][longitude]" placeholder="Longitud" aria-label="Longitud {{ $index + 1 }}">
                            <button type="button" class="btn btn-danger btnRemoveCoordinate" title="Eliminar coordenada" aria-label="Eliminar coordenada">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                @endfor
            @endforelse
        </div>
        <div class="d-flex flex-wrap gap-2 mb-2">
            <button type="button" class="btn btn-warning btn-sm" id="btnClearCoordinates">
                <i class="bi bi-arrow-counterclockwise"></i> Limpiar mapa y coordenadas
            </button>
        </div>
        <div id="zoneMapUsedLegend" class="zone-map-used-legend mb-2" aria-live="polite"></div>
        <div id="zoneOverlapWarning" class="alert alert-warning d-none py-2 px-3 mb-2" role="alert"></div>
        <div
            id="zoneMap"
            class="zone-map zone-map-editor"
            data-reference-zones="{{ json_encode($referenceZones ?? []) }}"
            data-current-coordinates="{{ json_encode($zone->coordinates ?? []) }}"
            aria-label="Mapa interactivo del perímetro de la zona"></div>
        <small class="text-muted d-block mt-1">Las áreas de colores indican zonas ya utilizadas. Dibuja el nuevo perímetro en un espacio libre usando el icono de polígono.</small>
    </div>
</div>
