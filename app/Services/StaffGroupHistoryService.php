<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\ScheduleChangeLog;
use App\Models\ScheduleChangeRecord;
use App\Models\StaffGroup;
use Illuminate\Support\Collection;

/**
 * Historial de cambios de un grupo de personal: cambios individuales (modificaciones de un día)
 * y cambios masivos (programación masiva y cambios masivos del módulo Gestión de Cambios).
 */
class StaffGroupHistoryService
{
    /**
     * @return array{individual: array<int, array<string, mixed>>, masivo: array<int, array<string, mixed>>, stats: array<string, int>}
     */
    public function build(StaffGroup $group, int $limit = 200): array
    {
        $scheduleIds = Schedule::query()->where('staff_group_id', $group->id)->pluck('id');

        return [
            'individual' => $this->individual($group, $limit),
            'masivo' => $this->masivo($group, $scheduleIds, $limit),
            'stats' => [
                'total' => $scheduleIds->count(),
                'upcoming' => Schedule::query()
                    ->where('staff_group_id', $group->id)
                    ->whereDate('schedule_date', '>=', today())
                    ->whereIn('status', Schedule::OPERABLE_STATUSES)
                    ->count(),
                'rescheduled' => Schedule::query()
                    ->where('staff_group_id', $group->id)
                    ->where('status', Schedule::STATUS_REPROGRAMADO)
                    ->count(),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function individual(StaffGroup $group, int $limit): array
    {
        return ScheduleChangeLog::query()
            ->with(['user:id,name', 'changeReason:id,name', 'schedule:id,schedule_date,batch_uuid'])
            ->whereHas('schedule', fn ($query) => $query->where('staff_group_id', $group->id))
            ->whereIn('action', ['rescheduled', 'updated', 'created', 'finalized'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (ScheduleChangeLog $log) => [
                'date' => $log->created_at?->format('d/m/Y H:i'),
                'timestamp' => $log->created_at?->timestamp ?? 0,
                'user' => $log->user?->name ?? 'Sistema',
                'action' => $this->actionLabel($log->action),
                'schedule_date' => $log->schedule?->schedule_date?->format('d/m/Y'),
                'reason' => $log->changeReason?->name,
                'reason_detail' => $log->reason_detail,
                'description' => $log->description,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, int>  $scheduleIds
     * @return array<int, array<string, mixed>>
     */
    private function masivo(StaffGroup $group, Collection $scheduleIds, int $limit): array
    {
        $rows = collect();

        // 1) Programaciones masivas que generaron programaciones de este grupo.
        $bulkLogs = ScheduleChangeLog::query()
            ->with(['user:id,name', 'schedule:id,schedule_date,batch_uuid'])
            ->where('action', 'bulk_created')
            ->whereHas('schedule', fn ($query) => $query->where('staff_group_id', $group->id))
            ->get()
            ->groupBy(fn (ScheduleChangeLog $log) => $log->schedule?->batch_uuid ?? 'sin-lote');

        foreach ($bulkLogs as $logs) {
            $first = $logs->sortBy('created_at')->first();
            $dates = $logs->map(fn (ScheduleChangeLog $log) => $log->schedule?->schedule_date)->filter()->sort();

            $rows->push([
                'date' => $first->created_at?->format('d/m/Y H:i'),
                'timestamp' => $first->created_at?->timestamp ?? 0,
                'user' => $first->user?->name ?? 'Sistema',
                'action' => 'Programación masiva',
                'range' => $dates->isNotEmpty()
                    ? $dates->first()->format('d/m/Y').' al '.$dates->last()->format('d/m/Y')
                    : null,
                'count' => $logs->count(),
                'reason' => null,
                'reason_detail' => null,
                'description' => $logs->count().' programación(es) generada(s) para el grupo.',
            ]);
        }

        // 2) Cambios masivos (Gestión de Cambios) que afectaron programaciones del grupo.
        if ($scheduleIds->isNotEmpty()) {
            $idSet = $scheduleIds->flip();

            ScheduleChangeRecord::query()
                ->with(['user:id,name', 'changeReason:id,name'])
                ->latest()
                ->limit(500)
                ->get()
                ->each(function (ScheduleChangeRecord $record) use ($idSet, $rows) {
                    $affected = collect($record->affected_schedule_ids ?? [])->filter(fn ($id) => $idSet->has($id));
                    if ($affected->isEmpty()) {
                        return;
                    }

                    $rows->push([
                        'date' => $record->created_at?->format('d/m/Y H:i'),
                        'timestamp' => $record->created_at?->timestamp ?? 0,
                        'user' => $record->user?->name ?? 'Sistema',
                        'action' => 'Cambio masivo de '.mb_strtolower($record->change_type),
                        'range' => $record->applied_start_date?->format('d/m/Y').' al '.$record->applied_end_date?->format('d/m/Y'),
                        'count' => $affected->count(),
                        'reason' => $record->changeReason?->name,
                        'reason_detail' => $record->reason_detail,
                        'description' => $record->full_description
                            ?: trim(($record->before_summary ?? '').' → '.($record->after_summary ?? ''), ' →'),
                    ]);
                });
        }

        return $rows->sortByDesc('timestamp')->take($limit)->values()->all();
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'rescheduled' => 'Modificación (Reprogramado)',
            'updated' => 'Actualización',
            'created' => 'Programación creada',
            'finalized' => 'Finalizada',
            default => ucfirst($action),
        };
    }
}
