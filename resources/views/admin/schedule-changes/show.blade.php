@extends('adminlte::page')
@section('title', 'Detalles del Cambio #'.$scheduleChange->id)
@section('content')
<div class="card mb-3">
    <div class="card-header bg-primary text-white d-flex justify-content-between">
        <div>
            <h4 class="mb-0">Detalles del Cambio #{{ $scheduleChange->id }}</h4>
            <small><i class="bi bi-calendar-event"></i> {{ $scheduleChange->created_at?->format('d/m/Y H:i') }}</small>
        </div>
        <span class="badge bg-warning text-dark fs-6">{{ $scheduleChange->change_type }}</span>
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card border-danger h-100">
            <div class="card-header bg-danger text-white"><i class="bi bi-arrow-left"></i> Valores Anteriores</div>
            <div class="card-body">
                <p><strong>Resumen:</strong> {{ $scheduleChange->before_summary }}</p>
                @if($scheduleChange->before_data['replace'] ?? null)
                    <pre class="small bg-light p-2 rounded">{{ json_encode($scheduleChange->before_data['replace'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-success h-100">
            <div class="card-header bg-success text-white"><i class="bi bi-arrow-right"></i> Valores Nuevos</div>
            <div class="card-body">
                <p><strong>Resumen:</strong> {{ $scheduleChange->after_summary }}</p>
                @if($scheduleChange->after_data['replace'] ?? null)
                    <pre class="small bg-light p-2 rounded">{{ json_encode($scheduleChange->after_data['replace'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                @endif
            </div>
        </div>
    </div>
</div>
<div class="card mb-3">
    <div class="card-header bg-info text-white">Información del Cambio</div>
    <div class="card-body row g-3">
        <div class="col-md-3"><strong>Tipo:</strong> {{ $scheduleChange->change_type }}</div>
        <div class="col-md-3"><strong>Realizado por:</strong> {{ $scheduleChange->user?->name ?? 'Sistema' }}</div>
        <div class="col-md-3"><strong>Periodo aplicado:</strong> {{ $scheduleChange->applied_start_date?->format('d/m/Y') }} - {{ $scheduleChange->applied_end_date?->format('d/m/Y') }}</div>
        <div class="col-md-3"><strong>Programaciones afectadas:</strong> {{ $scheduleChange->affected_count }}</div>
        <div class="col-12"><strong>Motivo:</strong> {{ $scheduleChange->full_description }}</div>
    </div>
</div>
<a href="{{ route('admin.schedule-changes.index') }}" class="btn btn-outline-secondary">Volver al listado</a>
@stop
