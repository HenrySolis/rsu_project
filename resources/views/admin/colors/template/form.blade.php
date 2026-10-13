<div class="row g-3 brand-form align-items-stretch">
    <div class="col-md-7">
        <div class="form-group mb-3">
            {!! Form::label('name', 'Nombre del color') !!}
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => 'Ejemplo Rojo, Azul marino...',
                'required',
                'id' => 'colorName',
            ]) !!}
        </div>
        <div class="form-group mb-0">
            {!! Form::label('hex', 'Código hexadecimal') !!}
            <div class="color-hex-row">
                <input type="color" class="form-control form-control-color color-picker-input" id="colorHexPicker"
                    value="{{ isset($color) ? $color->hex : '#2563eb' }}" title="Elegir color" aria-label="Selector de color">
                {!! Form::text('hex', isset($color) ? $color->hex : '#2563eb', [
                    'class' => 'form-control font-monospace',
                    'placeholder' => '#2563eb',
                    'required',
                    'id' => 'colorHex',
                    'maxlength' => 7,
                    'pattern' => '^#[0-9A-Fa-f]{6}$',
                ]) !!}
            </div>
            <small class="text-muted">Formato: #RRGGBB</small>
        </div>
    </div>
    <div class="col-md-5">
        <div class="brand-preview color-preview-panel">
            <span class="brand-preview-label">Vista previa</span>
            <div id="colorPreviewSwatch" class="color-preview-swatch" style="background: {{ isset($color) ? $color->hex : '#2563eb' }};"></div>
            <span id="colorPreviewName" class="brand-preview-name">{{ isset($color) ? $color->name : 'Nuevo color' }}</span>
            <span id="colorPreviewHex" class="color-preview-hex">{{ isset($color) ? strtoupper($color->hex) : '#2563EB' }}</span>
        </div>
    </div>
</div>
