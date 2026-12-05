@php
    $today = \Carbon\Carbon::today('America/Lima')->toDateString();
    $startDateValue = isset($vacation) && $vacation->start_date ? $vacation->start_date->format('Y-m-d') : null;
    $endDateValue = isset($vacation) && $vacation->end_date ? $vacation->end_date->format('Y-m-d') : null;
    $endMin = $startDateValue ? max($today, $startDateValue) : $today;
@endphp

<div class="row g-3 vacation-form-fields"
    data-today="{{ $today }}"
    data-annual-limit="{{ \App\Models\VacationRequest::ANNUAL_DAYS }}"
    data-pending-employees='@json($pendingEmployeeIds ?? [])'
    data-approved-days='@json((object) ($approvedDaysMap ?? []))'
>
    <div class="col-md-6">
        {!! Form::label('employee_id', 'Personal *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-select', 'id' => 'employee_id', 'placeholder' => 'Seleccione personal nombrado o permanente', 'required']) !!}
        <small id="pending_request_warning" class="text-danger fw-semibold d-none d-block mt-1">
            Este personal ya tiene una solicitud Pendiente. Debe resolverse antes de registrar otra.
        </small>
    </div>
    <div class="col-md-6">
        {!! Form::label('days_requested', 'Días solicitados *') !!}
        {!! Form::number('days_requested', null, ['class' => 'form-control', 'id' => 'days_requested', 'min' => 1, 'max' => \App\Models\VacationRequest::ANNUAL_DAYS, 'step' => 1, 'required']) !!}
        <small id="days_balance_hint" class="text-muted d-block mt-1">Saldo anual de referencia: {{ \App\Models\VacationRequest::ANNUAL_DAYS }} días.</small>
        <small id="annual_limit_warning" class="text-danger fw-semibold d-none d-block mt-1"></small>
    </div>
    <div class="col-md-6">
        {!! Form::label('start_date', 'Fecha de inicio *') !!}
        {!! Form::date('start_date', $startDateValue, ['class' => 'form-control', 'id' => 'start_date', 'min' => $today, 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('end_date', 'Fecha de fin *') !!}
        {!! Form::date('end_date', $endDateValue, ['class' => 'form-control', 'id' => 'end_date', 'min' => $endMin, 'required']) !!}
    </div>
    <div class="col-12">
        {!! Form::label('notes', 'Notas') !!}
        {!! Form::textarea('notes', null, ['class' => 'form-control', 'id' => 'notes', 'rows' => 3, 'maxlength' => 2000, 'placeholder' => 'Observaciones adicionales (opcional)']) !!}
    </div>
    <div class="col-12">
        <div class="alert alert-warning mb-1">
            <strong>Importante:</strong> solo personal activo con contrato vigente nombrado o permanente. El periodo no puede cruzarse con otra solicitud pendiente o aprobada.
        </div>
    </div>
</div>
