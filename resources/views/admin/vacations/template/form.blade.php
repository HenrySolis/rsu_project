<div class="row g-3">
    <div class="col-md-6">
        {!! Form::label('employee_id', 'Personal *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-select', 'placeholder' => 'Seleccione personal nombrado o permanente', 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('days_requested', 'Días solicitados *') !!}
        {!! Form::number('days_requested', null, ['class' => 'form-control', 'min' => 1, 'max' => \App\Models\VacationRequest::ANNUAL_DAYS, 'step' => 1, 'required']) !!}
        <small class="text-muted">Saldo anual de referencia: {{ \App\Models\VacationRequest::ANNUAL_DAYS }} días.</small>
    </div>
    <div class="col-md-6">
        {!! Form::label('start_date', 'Fecha de inicio *') !!}
        {!! Form::date('start_date', isset($vacation) ? $vacation->start_date->format('Y-m-d') : null, ['class' => 'form-control', 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('end_date', 'Fecha de fin *') !!}
        {!! Form::date('end_date', isset($vacation) ? $vacation->end_date->format('Y-m-d') : null, ['class' => 'form-control', 'required']) !!}
    </div>
    <div class="col-12">
        {!! Form::label('notes', 'Notas') !!}
        {!! Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000, 'placeholder' => 'Observaciones adicionales (opcional)']) !!}
    </div>
    <div class="col-12">
        <div class="alert alert-warning mb-0">
            <strong>Importante:</strong> solo personal activo con contrato vigente nombrado o permanente. El periodo no puede cruzarse con otra solicitud pendiente o aprobada.
        </div>
    </div>
</div>
