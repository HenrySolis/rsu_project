<div class="row g-3 vacation-form">
    <div class="col-md-6">
        {!! Form::label('employee_id', 'Personal *') !!}
        {!! Form::select('employee_id', $employees, null, ['class' => 'form-control', 'placeholder' => 'Buscar empleado por nombre o DNI...', 'required']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('days', 'Días Solicitados *') !!}
        {!! Form::number('days', null, ['class' => 'form-control', 'min' => 1, 'max' => config('rsu.vacations.days_per_year', 30), 'placeholder' => 'Número de días', 'required', 'id' => 'vac_days']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('start_date', 'Fecha de Inicio *') !!}
        {!! Form::date('start_date', isset($vacation) ? $vacation->start_date->format('Y-m-d') : null, ['class' => 'form-control', 'min' => now()->format('Y-m-d'), 'required', 'id' => 'vac_start']) !!}
    </div>
    <div class="col-md-6">
        {!! Form::label('end_date_view', 'Fecha de Fin *') !!}
        {!! Form::date('end_date_view', isset($vacation) ? $vacation->end_date->format('Y-m-d') : null, ['class' => 'form-control bg-light', 'readonly', 'id' => 'vac_end']) !!}
        <small class="text-muted">Se calcula automáticamente (inicio + días - 1).</small>
    </div>
    <div class="col-12">
        {!! Form::label('notes', 'Notas') !!}
        {!! Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 500, 'placeholder' => 'Observaciones o comentarios sobre la solicitud...']) !!}
    </div>
    <div class="col-12">
        <div class="alert alert-warning mb-0">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> Importante:</strong>
            <ul class="mb-0 ps-3">
                <li>Solo personal <strong>nombrado</strong> y de contrato <strong>permanente</strong> puede solicitar vacaciones.</li>
                <li>No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes.</li>
                <li>Las solicitudes pendientes pueden ser editadas o eliminadas.</li>
            </ul>
        </div>
    </div>
</div>
