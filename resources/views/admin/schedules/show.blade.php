@extends('adminlte::page')

@section('title', 'Detalle de Programación')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Detalle de Programación — {{ $schedule->schedule_date?->format('d/m/Y') }}</h4>
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary btn-sm">Volver al listado</a>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><strong>Estado:</strong> {{ $schedule->status }}</div>
                <div class="col-md-3"><strong>Zona:</strong> {{ $schedule->zone?->name }}</div>
                <div class="col-md-3"><strong>Turno:</strong> {{ $schedule->shift?->name }}</div>
                <div class="col-md-3"><strong>Vehículo:</strong> {{ $schedule->vehicle?->code }} — {{ $schedule->vehicle?->name }}</div>
                <div class="col-md-6"><strong>Conductor:</strong> {{ trim(($schedule->driver?->names ?? '').' '.($schedule->driver?->last_names ?? '')) }}</div>
                <div class="col-md-6"><strong>Ayudantes:</strong> {{ $schedule->helpers->map(fn ($e) => trim($e->names.' '.$e->last_names))->join(', ') ?: '—' }}</div>
                <div class="col-12"><strong>Observaciones:</strong> {{ $schedule->observations ?: '—' }}</div>
            </div>

            <hr>
            <h5>Historial de cambios</h5>
            <ul class="list-group">
                @forelse ($schedule->changeLogs as $log)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $log->description }} <small class="text-muted">({{ $log->action }})</small></span>
                        <span class="text-muted">{{ $log->created_at?->format('d/m/Y H:i') }} — {{ $log->user?->name ?? 'Sistema' }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Sin registros de historial.</li>
                @endforelse
            </ul>
        </div>
    </div>
@stop
