@php
    $photoSrc = isset($employee) && ! empty($employee->photo) ? $employee->photo : asset('images/default-avatar.png');
    $photoName = isset($employee) && ! empty($employee->photo) ? 'Foto actual' : 'Sin archivo seleccionado';
    $hasPhoto = isset($employee) && ! empty($employee->photo);
    $selectedTypeId = old('employee_type_id', isset($employee) ? $employee->employee_type_id : null);
    $selectedTypeName = ($selectedTypeId && isset($employeeTypes[$selectedTypeId])) ? strtolower((string) $employeeTypes[$selectedTypeId]) : '';
    $isConductor = str_contains($selectedTypeName, 'conductor');
@endphp

<div class="row g-3 employee-form align-items-stretch">
    <div class="col-md-8">
        <div class="row">
            <div class="col-md-6 mb-3">
                {!! Form::label('dni', 'DNI *') !!}
                {!! Form::text('dni', null, ['class' => 'form-control', 'placeholder' => '8 dígitos numéricos', 'required', 'maxlength' => '8', 'pattern' => '\d{8}', 'title' => 'Debe contener exactamente 8 números']) !!}
            </div>
            <div class="col-md-6 mb-3">
                {!! Form::label('employee_type_id', 'Tipo de Personal *') !!}
                {!! Form::select('employee_type_id', $employeeTypes, null, ['class' => 'form-control', 'placeholder' => 'Seleccione un tipo', 'required', 'id' => 'employee_type_id']) !!}
            </div>
            
            <div class="col-md-6 mb-3">
                {!! Form::label('names', 'Nombres *') !!}
                {!! Form::text('names', null, ['class' => 'form-control', 'placeholder' => 'Ingrese los nombres', 'required']) !!}
            </div>
            <div class="col-md-6 mb-3">
                {!! Form::label('last_names', 'Apellidos *') !!}
                {!! Form::text('last_names', null, ['class' => 'form-control', 'placeholder' => 'Ingrese los apellidos', 'required']) !!}
            </div>

            <div class="col-md-6 mb-3">
                {!! Form::label('birth_date', 'Fecha de Nacimiento *') !!}
                {!! Form::date('birth_date', null, ['class' => 'form-control', 'required']) !!}
            </div>
            
            <!-- CONTENEDOR PARA LA LICENCIA -->
            <div class="col-md-6 mb-3" id="license_wrapper" style="{{ $isConductor ? '' : 'display: none;' }}">
                {!! Form::label('license', 'Licencia *') !!}
                {!! Form::text('license', null, ['class' => 'form-control', 'placeholder' => 'Ej: Q12345678', 'id' => 'license', 'maxlength' => '9', 'pattern' => '[A-Za-z]\d{8}', 'title' => 'Una letra seguida de 8 números']) !!}
            </div>

            <div class="col-md-6 mb-3">
                {!! Form::label('phone', 'Teléfono') !!}
                {!! Form::text('phone', null, ['class' => 'form-control', 'placeholder' => 'Número de contacto', 'maxlength' => '9']) !!}
            </div>
            <div class="col-md-6 mb-3">
                {!! Form::label('email', 'Email *') !!}
                {!! Form::email('email', null, ['class' => 'form-control', 'placeholder' => 'correo@ejemplo.com', 'required', 'autocomplete' => 'off']) !!}
            </div>

            <!-- EL ESTADO SOLO SE MUESTRA AL EDITAR -->
            @if(isset($employee))
                <div class="col-md-6 mb-3">
                    {!! Form::label('status', 'Estado *') !!}
                    {!! Form::select('status', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], null, ['class' => 'form-control', 'required']) !!}
                </div>
            @endif

            <div class="col-md-6 mb-3">
                {!! Form::label('password', 'Contraseña *') !!}
                <div class="input-group">
                    {!! Form::password('password', ['class' => 'form-control', 'id' => 'password_input', 'placeholder' => isset($employee) ? 'Dejar en blanco para no cambiar' : 'Mínimo 6 caracteres', isset($employee) ? '' : 'required', 'autocomplete' => 'new-password']) !!}
                    <button class="btn btn-outline-secondary" type="button" id="btnTogglePassword" title="Mantener presionado para ver">
                        <i class="bi bi-eye-fill"></i>
                    </button>
                </div>
            </div>

            <div class="col-md-12 mb-3">
                {!! Form::label('address', 'Dirección *') !!}
                {!! Form::text('address', null, ['class' => 'form-control', 'placeholder' => 'Ej. Av. Principal 123', 'required']) !!}
            </div>
        </div>
    </div>

    <!-- Foto de Perfil (Sin cambios) -->
    <div class="col-md-4 employee-preview-col">
        <div class="form-group mb-3">
            {!! Form::label('photo', 'Foto de Perfil') !!}
            {!! Form::file('photo', ['class' => 'form-control', 'accept' => 'image/*', 'id' => 'photo']) !!}
        </div>
        <div class="employee-preview {{ $hasPhoto ? 'has-photo' : '' }}">
            <span class="employee-preview-label">Vista previa</span>
            <div class="employee-preview-frame">
                <img id="photoPreview" src="{{ $photoSrc }}" alt="Vista previa de la foto"
                    style="display:block;width:100%;height:144px;max-width:100%;max-height:144px;object-fit:cover;border-radius:8px;">
            </div>
            <span id="photoFileName" class="employee-preview-name mt-2 d-block text-center text-muted" style="font-size: 12px;">{{ $photoName }}</span>
        </div>
    </div>
</div>