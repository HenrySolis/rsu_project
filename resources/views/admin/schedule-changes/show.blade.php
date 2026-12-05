@extends('adminlte::page')
@section('title', 'Detalles del Cambio #'.$scheduleChange->id)
@section('content')
@php
    $parseDetail = function (string $type, ?string $summary, ?array $data): array {
        $summaryText = trim((string) ($summary ?? ''));
        $sample = $data['samples'][0] ?? [];

        if ($type === \App\Models\ScheduleChangeRecord::TYPE_SHIFT) {
            if (preg_match('/^(.+?)\s*\((\d{2}:\d{2}(?::\d{2})?)\s*-\s*(\d{2}:\d{2}(?::\d{2})?)\)$/', $summaryText, $m)) {
                return [
                    ['label' => 'TURNO', 'value' => trim($m[1]), 'icon' => 'bi-clock', 'bg' => '#fde8e8', 'fg' => '#dc3545'],
                    ['label' => 'HORA DE ENTRADA', 'value' => $m[2], 'icon' => 'bi-box-arrow-in-right', 'bg' => '#e0f2fe', 'fg' => '#0284c7'],
                    ['label' => 'HORA DE SALIDA', 'value' => $m[3], 'icon' => 'bi-box-arrow-right', 'bg' => '#dcfce7', 'fg' => '#16a34a'],
                ];
            }

            return [
                ['label' => 'TURNO', 'value' => $summaryText ?: ($sample['shift'] ?? '—'), 'icon' => 'bi-clock', 'bg' => '#fde8e8', 'fg' => '#dc3545'],
                ['label' => 'HORA DE ENTRADA', 'value' => $sample['shift_start'] ?? '—', 'icon' => 'bi-box-arrow-in-right', 'bg' => '#e0f2fe', 'fg' => '#0284c7'],
                ['label' => 'HORA DE SALIDA', 'value' => $sample['shift_end'] ?? '—', 'icon' => 'bi-box-arrow-right', 'bg' => '#dcfce7', 'fg' => '#16a34a'],
            ];
        }

        if ($type === \App\Models\ScheduleChangeRecord::TYPE_VEHICLE) {
            $capacity = null;
            $clean = $summaryText;
            if (preg_match('/\(Cap\.\s*(\d+)\)\s*$/u', $summaryText, $cm)) {
                $capacity = $cm[1].' ocupantes';
                $clean = trim(preg_replace('/\s*\(Cap\.\s*\d+\)\s*$/u', '', $summaryText));
            }
            $parts = explode(' - ', $clean, 2);

            return [
                ['label' => 'CÓDIGO', 'value' => trim($parts[0] ?? $clean) ?: '—', 'icon' => 'bi-upc-scan', 'bg' => '#e0f2fe', 'fg' => '#0284c7'],
                ['label' => 'VEHÍCULO', 'value' => trim($parts[1] ?? $clean) ?: '—', 'icon' => 'bi-truck', 'bg' => '#fef3c7', 'fg' => '#d97706'],
                ['label' => 'CAPACIDAD', 'value' => $capacity ?: 'No especificada', 'icon' => 'bi-people-fill', 'bg' => '#dcfce7', 'fg' => '#16a34a'],
            ];
        }

        $roleLabel = $type === \App\Models\ScheduleChangeRecord::TYPE_DRIVER ? 'Conductor' : 'Ayudante / Ocupante';
        $refShift = $sample['shift'] ?? null;
        $refDate = ! empty($sample['schedule_date']) ? \Carbon\Carbon::parse($sample['schedule_date'])->format('d/m/Y') : null;
        $refText = trim(($refShift ? $refShift : '').($refDate ? ($refShift ? ' · ' : '').$refDate : ''));

        return [
            ['label' => 'PERSONAL', 'value' => $summaryText ?: '—', 'icon' => 'bi-person-fill', 'bg' => '#e0f2fe', 'fg' => '#0284c7'],
            ['label' => 'ROL', 'value' => $roleLabel, 'icon' => 'bi-person-badge', 'bg' => '#fef3c7', 'fg' => '#d97706'],
            ['label' => 'PROGRAMACIÓN DE REFERENCIA', 'value' => $refText ?: 'Periodo del cambio', 'icon' => 'bi-calendar2-week', 'bg' => '#dcfce7', 'fg' => '#16a34a'],
        ];
    };

    $beforeRows = $parseDetail($scheduleChange->change_type, $scheduleChange->before_summary, $scheduleChange->before_data);
    $afterRows = $parseDetail($scheduleChange->change_type, $scheduleChange->after_summary, $scheduleChange->after_data);
@endphp

<div class="container-fluid py-2" style="max-width: 1120px;">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
        <div class="card-header border-0 py-3 px-4 text-white" style="background: #0b4170;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 w-100">
                <div>
                    <h4 class="mb-1 fw-bold d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Detalles del Cambio #{{ $scheduleChange->id }}</span>
                    </h4>
                    <small class="opacity-75 d-inline-flex align-items-center gap-1">
                        <i class="bi bi-calendar-event"></i>
                        <span>{{ $scheduleChange->created_at?->format('d/m/Y H:i') }}</span>
                    </small>
                </div>
                <span class="badge rounded-pill bg-warning text-dark px-3 py-2 fs-6 fw-semibold d-inline-flex align-items-center gap-1 shadow-sm ms-auto">
                    <i class="bi bi-clock-history"></i>
                    <span>{{ $scheduleChange->change_type }}</span>
                </span>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header border-0 py-3 px-4 text-white d-flex align-items-center gap-3" style="background: #dc3545;">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(255,255,255,.22);">
                        <i class="bi bi-arrow-left"></i>
                    </span>
                    <div>
                        <div class="fw-bold lh-sm">Valores Anteriores</div>
                        <small class="opacity-75">Estado previo al cambio</small>
                    </div>
                </div>
                <div class="card-body p-0 bg-white">
                    @foreach ($beforeRows as $idx => $row)
                        <div class="d-flex align-items-center gap-3 px-4 py-3 {{ $idx < count($beforeRows) - 1 ? 'border-bottom' : '' }}">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: {{ $row['bg'] }}; color: {{ $row['fg'] }};">
                                <i class="bi {{ $row['icon'] }}"></i>
                            </span>
                            <div>
                                <div class="text-uppercase text-muted fw-semibold" style="font-size: 11px; letter-spacing: .04em;">{{ $row['label'] }}</div>
                                <div class="fw-semibold text-dark fs-6">{{ $row['value'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden h-100">
                <div class="card-header border-0 py-3 px-4 text-white d-flex align-items-center gap-3" style="background: #198754;">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(255,255,255,.22);">
                        <i class="bi bi-arrow-right"></i>
                    </span>
                    <div>
                        <div class="fw-bold lh-sm">Valores Nuevos</div>
                        <small class="opacity-75">Estado después del cambio</small>
                    </div>
                </div>
                <div class="card-body p-0 bg-white">
                    @foreach ($afterRows as $idx => $row)
                        <div class="d-flex align-items-center gap-3 px-4 py-3 {{ $idx < count($afterRows) - 1 ? 'border-bottom' : '' }}">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: {{ $row['bg'] }}; color: {{ $row['fg'] }};">
                                <i class="bi {{ $row['icon'] }}"></i>
                            </span>
                            <div>
                                <div class="text-uppercase text-muted fw-semibold" style="font-size: 11px; letter-spacing: .04em;">{{ $row['label'] }}</div>
                                <div class="fw-semibold text-success fs-6">{{ $row['value'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
        <div class="card-header border-0 py-3 px-4 text-white d-flex align-items-center gap-3" style="background: #0e9aa7;">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(255,255,255,.22);">
                <i class="bi bi-info-lg"></i>
            </span>
            <div>
                <div class="fw-bold lh-sm">Información del Cambio</div>
                <small class="opacity-75">Detalles adicionales del proceso</small>
            </div>
        </div>
        <div class="card-body p-4 bg-white">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-3 text-center h-100 bg-light-subtle">
                        <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2 text-white" style="width: 44px; height: 44px; background: #0284c7;">
                            <i class="bi bi-arrow-left-right fs-5"></i>
                        </div>
                        <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 11px;">TIPO DE CAMBIO</div>
                        <span class="badge rounded-pill bg-warning text-dark px-3 py-1 fw-semibold">{{ $scheduleChange->change_type }}</span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-3 text-center h-100 bg-light-subtle">
                        <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2 text-white" style="width: 44px; height: 44px; background: #0b2c5e;">
                            <i class="bi bi-person-gear fs-5"></i>
                        </div>
                        <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 11px;">REALIZADO POR</div>
                        <div class="fw-bold text-dark">{{ $scheduleChange->user?->name ?? 'Sistema' }}</div>
                        @if ($scheduleChange->user?->email)
                            <small class="text-muted d-block text-truncate">{{ $scheduleChange->user->email }}</small>
                        @endif
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-3 text-center h-100 bg-light-subtle">
                        <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2 text-dark" style="width: 44px; height: 44px; background: #f59e0b;">
                            <i class="bi bi-calendar-range fs-5"></i>
                        </div>
                        <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 11px;">PERIODO APLICADO</div>
                        <div class="fw-bold text-dark small">
                            {{ $scheduleChange->applied_start_date?->format('d/m/Y') }} - {{ $scheduleChange->applied_end_date?->format('d/m/Y') }}
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-3 text-center h-100 bg-light-subtle">
                        <div class="rounded-3 d-inline-flex align-items-center justify-content-center mb-2 text-white" style="width: 44px; height: 44px; background: #16a34a;">
                            <i class="bi bi-list-check fs-5"></i>
                        </div>
                        <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 11px;">PROGRAMACIONES AFECTADAS</div>
                        <div class="fw-bold text-dark fs-5">{{ $scheduleChange->affected_count }}</div>
                    </div>
                </div>
            </div>

            <div class="rounded-3 p-3" style="background: #eef6ff; border: 1px solid #cfe2ff;">
                <div class="fw-semibold text-primary mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-chat-dots-fill"></i>
                    <span>Motivo del Cambio</span>
                </div>
                <div class="text-dark">{{ $scheduleChange->full_description ?: '—' }}</div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-start">
        <a href="{{ route('admin.schedule-changes.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver al listado
        </a>
    </div>
</div>
@stop
