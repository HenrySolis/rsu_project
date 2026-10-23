@php
    $selectedDate = isset($holiday) ? $holiday->holiday_date?->format('Y-m-d') : null;
    $weekdayHint = 'Seleccione una fecha';

    if ($selectedDate) {
        $weekdayHint = \Illuminate\Support\Carbon::parse($selectedDate)
            ->locale('es')
            ->translatedFormat('l');
    }
@endphp

<div class="holiday-form-fields">
    <div class="mb-3">
        {!! Form::label('holiday_date', 'Fecha del Feriado *', ['class' => 'form-label fw-semibold']) !!}
        {!! Form::date('holiday_date', $selectedDate, [
            'class' => 'form-control',
            'id' => 'holiday_date_input',
            'required',
        ]) !!}
        <div id="holidayWeekdayHint" class="form-text text-primary fw-semibold">
            Día: {{ $weekdayHint }}
        </div>
    </div>

    <div class="mb-3">
        {!! Form::label('description', 'Descripción *', ['class' => 'form-label fw-semibold']) !!}
        {!! Form::text('description', null, [
            'class' => 'form-control',
            'maxlength' => 200,
            'placeholder' => 'Descripción del día feriado',
            'required',
        ]) !!}
    </div>

    <div class="mb-3">
        {!! Form::label('status', 'Estado', ['class' => 'form-label fw-semibold']) !!}
        {!! Form::select('status', ['Activo' => 'Activo', 'Inactivo' => 'Inactivo'], isset($holiday) ? $holiday->status : 'Activo', [
            'class' => 'form-select',
            'required',
        ]) !!}
        <div class="form-text text-muted">
            Los feriados inactivos no se considerarán en las validaciones de programación.
        </div>
    </div>

    <div class="alert alert-info holiday-info-box mb-0" role="note">
        <div class="fw-bold mb-2"><i class="bi bi-info-circle"></i> Información:</div>
        <ul class="mb-0 ps-3">
            <li>Los días feriados afectan la programación de rutas.</li>
            <li>Puede cargar los feriados oficiales de Perú usando el botón <strong>Cargar Feriados Perú</strong>.</li>
            <li>Los feriados inactivos no se consideran en las validaciones.</li>
        </ul>
    </div>
</div>
