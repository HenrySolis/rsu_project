@php
    $selDept = old('department', $zone->department ?? 'Lambayeque');
    $selProv = old('province', $zone->province ?? 'Chiclayo');
    $selDist = old('district', $zone->district ?? 'José Leonardo Ortiz');
@endphp
<div class="row g-3 zone-form" data-ubigeo="{{ json_encode($ubigeo) }}"
     data-center="{{ json_encode(config('rsu.zones.center')) }}"
     data-bounds="{{ json_encode(config('rsu.zones.bounds')) }}"
     data-current-id="{{ $zone->id ?? '' }}"
     data-coords="{{ json_encode($zone->coordinates ?? []) }}"
     data-province="{{ $selProv }}" data-district="{{ $selDist }}">
    <div class="col-12">
        {!! Form::label('name', 'Nombre de la Zona *') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => 'Nombre de la zona', 'required']) !!}
    </div>
    <div class="col-md-4">
        {!! Form::label('department', 'Departamento *') !!}
        {!! Form::select('department', $departments, $selDept, ['class' => 'form-control', 'required', 'id' => 'zone_department']) !!}
    </div>
    <div class="col-md-4">
        {!! Form::label('province', 'Provincia *') !!}
        <select name="province" id="zone_province" class="form-control" required></select>
    </div>
    <div class="col-md-4">
        {!! Form::label('district', 'Distrito *') !!}
        <select name="district" id="zone_district" class="form-control" required></select>
    </div>
    <div class="col-12">
        {!! Form::label('description', 'Descripción') !!}
        {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 500, 'placeholder' => 'Agregue una descripción de la zona']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('average_waste', 'Residuos Promedio (kg) *') !!}
        {!! Form::number('average_waste', isset($zone) ? (float) $zone->average_waste : null, ['class' => 'form-control', 'step' => '0.01', 'min' => 0, 'placeholder' => 'Ej: 150.00', 'required']) !!}
        <small class="text-muted">Cantidad promedio de residuos generados por día.</small>
    </div>
    <div class="col-md-6">
        {!! Form::label('status', 'Estado') !!}
        {!! Form::select('status', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], null, ['class' => 'form-control']) !!}
    </div>

    <div class="col-12">
        <label class="fw-bold"><i class="bi bi-geo-alt-fill text-danger"></i> Coordenadas del Perímetro *</label>
        <div class="input-group mb-2">
            <input type="text" id="zoneSearch" class="form-control" placeholder="Escriba una dirección o lugar (ej. Av. Chiclayo, Pampas de Reque)">
            <button type="button" class="btn btn-outline-secondary" id="btnZoneSearch"><i class="bi bi-search"></i> Buscar</button>
        </div>
        <div class="input-group mb-2">
            <input type="number" step="any" id="zoneLat" class="form-control" placeholder="Latitud">
            <input type="number" step="any" id="zoneLng" class="form-control" placeholder="Longitud">
            <button type="button" class="btn btn-danger" id="btnZoneClear" title="Eliminar todas las coordenadas"><i class="bi bi-trash3-fill"></i></button>
        </div>
        <div class="mb-2">
            <button type="button" class="btn btn-primary btn-sm" id="btnZoneAddPoint"><i class="bi bi-plus-lg"></i> Agregar Coordenada</button>
            <button type="button" class="btn btn-warning btn-sm" id="btnZoneCenter"><i class="bi bi-bullseye"></i> Centrar Mapa y Coordenadas</button>
        </div>
        <small class="text-muted d-block mb-2">Use el ícono de polígono del mapa para trazar el perímetro, o agregue coordenadas manualmente (mínimo 3).</small>
        <input type="hidden" name="coordinates" id="zoneCoordinates" value="{{ json_encode($zone->coordinates ?? []) }}">
        <div id="zonePointsList" class="mb-2"></div>
        <label class="fw-bold">Mapa interactivo de la zona</label>
        <div id="zoneMap" style="height: 380px; border-radius: 8px; border: 1px solid #dee2e6;"></div>
        <small class="text-muted">Dibuje y ajuste el perímetro directamente sobre el mapa. Las zonas ya creadas se muestran en rojo como referencia.</small>
    </div>
</div>
