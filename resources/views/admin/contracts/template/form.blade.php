<div class="row g-3 contract-form">
    <div class="col-md-12 mb-3">
        {!! Form::label('employee_id', 'Personal *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-control', 'placeholder' => 'Seleccione al empleado', 'required']) !!}
    </div>
    
    <div class="col-md-12 mb-3">
        {!! Form::label('type', 'Tipo de Contrato *') !!}
        {!! Form::select('type', ['Permanente' => 'Permanente', 'Nombrado' => 'Nombrado', 'Eventual' => 'Eventual'], null, ['class' => 'form-control', 'required', 'id' => 'contract_type']) !!}
    </div>

    <div class="col-md-6 mb-3">
        {!! Form::label('start_date', 'Fecha de Inicio *') !!}
        {!! Form::date('start_date', isset($contract) ? $contract->start_date->format('Y-m-d') : null, ['class' => 'form-control', 'required']) !!}
    </div>

    <!-- Contenedor dinámico para la fecha de finalización -->
    <div class="col-md-6 mb-3" id="end_date_wrapper" style="display: none;">
        {!! Form::label('end_date', 'Fecha de Finalización *') !!}
        {!! Form::date('end_date', isset($contract) && $contract->end_date ? $contract->end_date->format('Y-m-d') : null, ['class' => 'form-control', 'id' => 'end_date']) !!}
        <small class="text-muted">Requerido para contratos eventuales</small>
    </div>

    <div class="col-md-6 mb-3">
        {!! Form::label('salary', 'Salario *') !!}
        <div class="input-group">
            <span class="input-group-text">S/</span>
            {!! Form::number('salary', null, ['class' => 'form-control', 'step' => '0.01', 'min' => '0', 'required']) !!}
        </div>
    </div>

    <div class="col-md-6 mb-3 d-flex align-items-center">
        <div class="form-check form-switch mt-4">
            {!! Form::hidden('is_active', 0) !!}
            {!! Form::checkbox('is_active', 1, isset($contract) ? $contract->is_active : true, ['class' => 'form-check-input', 'id' => 'is_active', 'role' => 'switch', 'style' => 'width: 40px; height: 20px;']) !!}
            {!! Form::label('is_active', '¿Contrato Activo?', ['class' => 'form-check-label fw-bold ms-2 mt-1']) !!}
        </div>
    </div>
</div>