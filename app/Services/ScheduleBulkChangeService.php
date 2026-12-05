<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\ScheduleChangeLog;
use App\Models\ScheduleChangeRecord;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleBulkChangeService
{
    public function apply(array $payload, ?User $user): ScheduleChangeRecord
    {
        return DB::transaction(function () use ($payload, $user) {
            $schedules = $this->matchingSchedules($payload);
            $affectedIds = [];
            $beforeSamples = [];
            $afterSamples = [];
            $beforeStates = [];
            $afterStates = [];
            $pendingLogs = [];

            foreach ($schedules as $schedule) {
                $before = $this->scheduleSnapshot($schedule);
                $beforeState = $this->scheduleState($schedule);
                $this->validateChangeForSchedule($schedule, $payload);
                $changed = $this->applyChangeToSchedule($schedule, $payload);

                if (! $changed) {
                    continue;
                }

                $schedule->refresh()->load(['shift', 'vehicle', 'driver', 'helpers']);
                $after = $this->scheduleSnapshot($schedule);
                $afterState = $this->scheduleState($schedule);
                $affectedIds[] = $schedule->id;
                $beforeSamples[] = $before;
                $afterSamples[] = $after;
                $beforeStates[(string) $schedule->id] = $beforeState;
                $afterStates[(string) $schedule->id] = $afterState;
                $pendingLogs[] = [
                    'schedule_id' => $schedule->id,
                    'before' => $before,
                    'after' => $after,
                ];
            }

            if ($affectedIds === []) {
                return new ScheduleChangeRecord(['affected_count' => 0]);
            }

            $beforeSummary = $this->buildSummary($payload['change_type'], $payload, 'before');
            $afterSummary = $this->buildSummary($payload['change_type'], $payload, 'after');

            $record = ScheduleChangeRecord::create([
                'change_type' => $payload['change_type'],
                'user_id' => $user?->id,
                'change_reason_id' => $payload['change_reason_id'],
                'reason_detail' => $payload['reason_detail'] ?? null,
                'full_description' => $payload['full_description'],
                'applied_start_date' => $payload['start_date'],
                'applied_end_date' => $payload['end_date'],
                'zone_ids' => $payload['zone_ids'] ?? null,
                'before_summary' => $beforeSummary,
                'after_summary' => $afterSummary,
                'before_data' => [
                    'samples' => array_slice($beforeSamples, 0, 3),
                    'replace' => $this->replacePayload($payload, 'before'),
                    'ids' => $this->rawReplaceIds($payload, 'before'),
                    'schedules' => $beforeStates,
                ],
                'after_data' => [
                    'samples' => array_slice($afterSamples, 0, 3),
                    'replace' => $this->replacePayload($payload, 'after'),
                    'ids' => $this->rawReplaceIds($payload, 'after'),
                    'schedules' => $afterStates,
                ],
                'affected_schedule_ids' => $affectedIds,
                'affected_count' => count($affectedIds),
            ]);

            $logDescription = $this->appliedLogDescription(
                $payload['change_type'],
                $beforeSummary,
                $afterSummary,
                $payload['full_description'] ?? null
            );

            foreach ($pendingLogs as $entry) {
                ScheduleChangeLog::create([
                    'schedule_id' => $entry['schedule_id'],
                    'user_id' => $user?->id,
                    'action' => 'bulk_changed',
                    'change_reason_id' => $payload['change_reason_id'] ?? null,
                    'reason_detail' => $payload['reason_detail'] ?? null,
                    'description' => $logDescription,
                    'snapshot' => [
                        'change_record_id' => $record->id,
                        'change_type' => $payload['change_type'],
                        'before' => $entry['before'],
                        'after' => $entry['after'],
                    ],
                ]);
            }

            return $record;
        });
    }

    private function matchingSchedules(array $payload)
    {
        return Schedule::query()
            ->with(['shift', 'vehicle', 'driver', 'helpers'])
            ->whereDate('schedule_date', '>=', $payload['start_date'])
            ->whereDate('schedule_date', '<=', $payload['end_date'])
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->when(! empty($payload['zone_ids']), fn ($q) => $q->whereIn('zone_id', $payload['zone_ids']))
            ->get();
    }

    private function validateChangeForSchedule(Schedule $schedule, array $payload): void
    {
        $type = $payload['change_type'];
        $currentHelperIds = $schedule->helpers->pluck('id')->map(fn ($id) => (int) $id)->all();

        $isTargeted = match ($type) {
            ScheduleChangeRecord::TYPE_SHIFT => (int) $schedule->shift_id === (int) $payload['replace_shift_id'],
            ScheduleChangeRecord::TYPE_DRIVER => (int) $schedule->driver_employee_id === (int) $payload['replace_employee_id'],
            ScheduleChangeRecord::TYPE_OCCUPANT => in_array((int) $payload['replace_employee_id'], $currentHelperIds, true),
            ScheduleChangeRecord::TYPE_VEHICLE => (int) $schedule->vehicle_id === (int) $payload['replace_vehicle_id'],
            default => false,
        };

        if (! $isTargeted) {
            return;
        }

        $dateLabel = $schedule->schedule_date?->format('d/m/Y') ?? (string) $schedule->schedule_date;
        $targetShiftId = $type === ScheduleChangeRecord::TYPE_SHIFT ? (int) $payload['new_shift_id'] : (int) $schedule->shift_id;
        $targetShift = Shift::find($targetShiftId);
        $shiftName = $targetShift?->name ?? 'seleccionado';

        // Req. 08: El nuevo personal debe haber registrado asistencia Presente ese día y turno
        if (in_array($type, [ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT], true)) {
            $newEmployeeId = (int) $payload['new_employee_id'];
            if (! $this->employeeHasAttendance($newEmployeeId, $schedule->schedule_date, $targetShift)) {
                $empName = $this->employeeLabel($newEmployeeId);
                throw ValidationException::withMessages([
                    'new_employee_id' => ["{$empName} no registró asistencia Presente el {$dateLabel} en el turno {$shiftName} (Req. 08)."],
                ]);
            }
        }

        $targetVehicleId = $type === ScheduleChangeRecord::TYPE_VEHICLE ? (int) $payload['new_vehicle_id'] : (int) $schedule->vehicle_id;
        $targetDriverId = $type === ScheduleChangeRecord::TYPE_DRIVER ? (int) $payload['new_employee_id'] : (int) $schedule->driver_employee_id;
        $targetHelperIds = $type === ScheduleChangeRecord::TYPE_OCCUPANT
            ? array_map(
                fn (int $id) => $id === (int) $payload['replace_employee_id'] ? (int) $payload['new_employee_id'] : $id,
                $currentHelperIds
            )
            : $currentHelperIds;

        $this->assertNoScheduleConflicts($schedule, $targetShiftId, $targetVehicleId, $targetDriverId, $targetHelperIds);
    }

    private function employeeHasAttendance(int $employeeId, $date, ?Shift $shift): bool
    {
        $rows = Attendance::query()
            ->where('employee_id', $employeeId)
            ->whereDate('date', $date)
            ->where('status', 'Presente')
            ->get(['shift']);

        if ($rows->isEmpty()) {
            return false;
        }

        if (! $shift) {
            return true;
        }

        $shiftName = mb_strtolower(trim($shift->name));

        return $rows->contains(function (Attendance $attendance) use ($shiftName) {
            if (empty($attendance->shift)) {
                return true;
            }

            $attShift = mb_strtolower(trim((string) $attendance->shift));

            return $attShift === $shiftName || str_starts_with($attShift, $shiftName.' (');
        });
    }

    private function applyChangeToSchedule(Schedule $schedule, array $payload): bool
    {
        return match ($payload['change_type']) {
            ScheduleChangeRecord::TYPE_SHIFT => $this->applyShiftChange($schedule, $payload),
            ScheduleChangeRecord::TYPE_DRIVER => $this->applyDriverChange($schedule, $payload),
            ScheduleChangeRecord::TYPE_OCCUPANT => $this->applyOccupantChange($schedule, $payload),
            ScheduleChangeRecord::TYPE_VEHICLE => $this->applyVehicleChange($schedule, $payload),
            default => false,
        };
    }

    private function applyShiftChange(Schedule $schedule, array $payload): bool
    {
        if ((int) $schedule->shift_id !== (int) $payload['replace_shift_id']) {
            return false;
        }

        $schedule->update(['shift_id' => (int) $payload['new_shift_id']]);

        return true;
    }

    private function applyDriverChange(Schedule $schedule, array $payload): bool
    {
        if ((int) $schedule->driver_employee_id !== (int) $payload['replace_employee_id']) {
            return false;
        }

        $schedule->update(['driver_employee_id' => (int) $payload['new_employee_id']]);

        return true;
    }

    private function applyOccupantChange(Schedule $schedule, array $payload): bool
    {
        $helperIds = $schedule->helpers()->pluck('employees.id')->all();
        if (! in_array((int) $payload['replace_employee_id'], $helperIds, true)) {
            return false;
        }

        $updated = collect($helperIds)
            ->map(fn ($id) => (int) $id === (int) $payload['replace_employee_id'] ? (int) $payload['new_employee_id'] : (int) $id)
            ->unique()
            ->values()
            ->all();

        $schedule->helpers()->sync($updated);

        return true;
    }

    private function applyVehicleChange(Schedule $schedule, array $payload): bool
    {
        if ((int) $schedule->vehicle_id !== (int) $payload['replace_vehicle_id']) {
            return false;
        }

        $schedule->update(['vehicle_id' => (int) $payload['new_vehicle_id']]);

        return true;
    }

    private function scheduleSnapshot(Schedule $schedule): array
    {
        return [
            'schedule_id' => $schedule->id,
            'schedule_date' => $schedule->schedule_date?->toDateString(),
            'shift' => $schedule->shift?->name,
            'shift_start' => $schedule->shift?->start_time,
            'shift_end' => $schedule->shift?->end_time,
            'vehicle' => trim(($schedule->vehicle?->code ?? '').' - '.($schedule->vehicle?->name ?? '')),
            'driver' => trim(($schedule->driver?->names ?? '').' '.($schedule->driver?->last_names ?? '')),
            'helpers' => $schedule->helpers->map(fn ($e) => trim($e->names.' '.$e->last_names))->values()->all(),
        ];
    }

    private function scheduleState(Schedule $schedule): array
    {
        return [
            'schedule_id' => $schedule->id,
            'shift_id' => (int) $schedule->shift_id,
            'vehicle_id' => (int) $schedule->vehicle_id,
            'driver_employee_id' => (int) $schedule->driver_employee_id,
            'helper_ids' => $schedule->helpers->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'status' => $schedule->status,
        ];
    }

    public function revert(ScheduleChangeRecord $record, ?User $user): int
    {
        return DB::transaction(function () use ($record, $user) {
            $affectedIds = collect($record->affected_schedule_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            $revertedCount = 0;

            if ($affectedIds !== []) {
                $schedules = Schedule::query()
                    ->with(['shift', 'vehicle', 'driver', 'helpers'])
                    ->whereIn('id', $affectedIds)
                    ->get();

                $legacyBeforeId = $this->resolveLegacyEntityId($record->change_type, $record->before_data['ids'] ?? [], $record->before_summary);
                $legacyAfterId = $this->resolveLegacyEntityId($record->change_type, $record->after_data['ids'] ?? [], $record->after_summary);

                foreach ($schedules as $schedule) {
                    if ($schedule->trip()->exists()) {
                        $dateLabel = $schedule->schedule_date?->format('d/m/Y') ?? (string) $schedule->schedule_date;
                        throw ValidationException::withMessages([
                            'change_record' => ["No se puede revertir el cambio: la programación del {$dateLabel} ya tiene un recorrido registrado."],
                        ]);
                    }

                    $beforeState = $record->before_data['schedules'][(string) $schedule->id] ?? null;
                    $beforeRevert = $this->scheduleSnapshot($schedule);

                    $restored = $this->revertScheduleState($schedule, $record, $beforeState, $legacyBeforeId, $legacyAfterId);
                    if (! $restored) {
                        continue;
                    }

                    $schedule->refresh()->load(['shift', 'vehicle', 'driver', 'helpers']);
                    $afterRevert = $this->scheduleSnapshot($schedule);

                    $this->ensureAppliedChangeLogExists($schedule, $record, $afterRevert, $beforeRevert);

                    ScheduleChangeLog::create([
                        'schedule_id' => $schedule->id,
                        'user_id' => $user?->id,
                        'action' => 'change_reverted',
                        'change_reason_id' => $record->change_reason_id,
                        'reason_detail' => $record->reason_detail,
                        'description' => $this->revertedLogDescription($record),
                        'snapshot' => [
                            'reverted_change_record_id' => $record->id,
                            'change_type' => $record->change_type,
                            'before' => $beforeRevert,
                            'after' => $afterRevert,
                        ],
                    ]);

                    $revertedCount++;
                }
            }

            $record->delete();

            return $revertedCount;
        });
    }

    private function revertScheduleState(
        Schedule $schedule,
        ScheduleChangeRecord $record,
        ?array $beforeState,
        ?int $legacyBeforeId,
        ?int $legacyAfterId
    ): bool {
        $type = $record->change_type;
        $currentHelperIds = $schedule->helpers->pluck('id')->map(fn ($id) => (int) $id)->all();

        $targetShiftId = (int) $schedule->shift_id;
        $targetVehicleId = (int) $schedule->vehicle_id;
        $targetDriverId = (int) $schedule->driver_employee_id;
        $targetHelperIds = $currentHelperIds;
        $changed = false;

        if ($type === ScheduleChangeRecord::TYPE_SHIFT) {
            $restoreShiftId = (int) ($beforeState['shift_id'] ?? $legacyBeforeId ?? 0);
            if ($restoreShiftId <= 0 || ! Shift::whereKey($restoreShiftId)->exists()) {
                throw ValidationException::withMessages([
                    'change_record' => ['No se puede revertir el cambio porque el turno original ya no existe.'],
                ]);
            }
            if ((int) $schedule->shift_id !== $restoreShiftId) {
                $targetShiftId = $restoreShiftId;
                $changed = true;
            }
        } elseif ($type === ScheduleChangeRecord::TYPE_DRIVER) {
            $restoreDriverId = (int) ($beforeState['driver_employee_id'] ?? $legacyBeforeId ?? 0);
            if ($restoreDriverId <= 0 || ! Employee::whereKey($restoreDriverId)->exists()) {
                throw ValidationException::withMessages([
                    'change_record' => ['No se puede revertir el cambio porque el conductor original ya no existe.'],
                ]);
            }
            if ((int) $schedule->driver_employee_id !== $restoreDriverId) {
                $targetDriverId = $restoreDriverId;
                $changed = true;
            }
        } elseif ($type === ScheduleChangeRecord::TYPE_VEHICLE) {
            $restoreVehicleId = (int) ($beforeState['vehicle_id'] ?? $legacyBeforeId ?? 0);
            if ($restoreVehicleId <= 0 || ! Vehicle::whereKey($restoreVehicleId)->exists()) {
                throw ValidationException::withMessages([
                    'change_record' => ['No se puede revertir el cambio porque el vehículo original ya no existe.'],
                ]);
            }
            if ((int) $schedule->vehicle_id !== $restoreVehicleId) {
                $targetVehicleId = $restoreVehicleId;
                $changed = true;
            }
        } elseif ($type === ScheduleChangeRecord::TYPE_OCCUPANT) {
            $oldHelperId = (int) ($record->before_data['ids']['employee_id'] ?? $legacyBeforeId ?? 0);
            $newHelperId = (int) ($record->after_data['ids']['employee_id'] ?? $legacyAfterId ?? 0);
            if ($oldHelperId > 0 && $newHelperId > 0 && in_array($newHelperId, $currentHelperIds, true)) {
                if (! Employee::whereKey($oldHelperId)->exists()) {
                    throw ValidationException::withMessages([
                        'change_record' => ['No se puede revertir el cambio porque el ayudante original ya no existe.'],
                    ]);
                }
                $targetHelperIds = collect($currentHelperIds)
                    ->map(fn (int $id) => $id === $newHelperId ? $oldHelperId : $id)
                    ->unique()
                    ->values()
                    ->all();
                $changed = true;
            } elseif (! empty($beforeState['helper_ids'])) {
                $targetHelperIds = collect($beforeState['helper_ids'])->map(fn ($id) => (int) $id)->unique()->values()->all();
                $changed = $targetHelperIds !== $currentHelperIds;
            }
        }

        if (! $changed) {
            return false;
        }

        $this->assertNoScheduleConflicts($schedule, $targetShiftId, $targetVehicleId, $targetDriverId, $targetHelperIds, 'revertir el cambio');

        if ($type === ScheduleChangeRecord::TYPE_OCCUPANT) {
            $schedule->helpers()->sync($targetHelperIds);
        } else {
            $schedule->update([
                'shift_id' => $targetShiftId,
                'vehicle_id' => $targetVehicleId,
                'driver_employee_id' => $targetDriverId,
            ]);
        }

        return true;
    }

    private function assertNoScheduleConflicts(
        Schedule $schedule,
        int $targetShiftId,
        int $targetVehicleId,
        int $targetDriverId,
        array $targetHelperIds,
        string $contextVerb = 'aplicar el cambio'
    ): void {
        $dateLabel = $schedule->schedule_date?->format('d/m/Y') ?? (string) $schedule->schedule_date;
        $shiftName = Shift::find($targetShiftId)?->name ?? 'seleccionado';

        if (in_array($targetDriverId, $targetHelperIds, true)) {
            $driverName = $this->employeeLabel($targetDriverId);
            throw ValidationException::withMessages([
                'change_type' => ["Cruce al {$contextVerb} en la programación del {$dateLabel}: {$driverName} quedaría como conductor y ayudante a la vez."],
            ]);
        }

        if (count($targetHelperIds) !== count(array_unique($targetHelperIds))) {
            throw ValidationException::withMessages([
                'change_type' => ["Cruce al {$contextVerb} en la programación del {$dateLabel}: habría ayudantes duplicados en esa programación."],
            ]);
        }

        $overlappingShiftIds = Shift::overlappingIds($targetShiftId);

        foreach (array_values(array_unique(array_merge([$targetDriverId], $targetHelperIds))) as $employeeId) {
            $conflict = Schedule::query()
                ->whereDate('schedule_date', $schedule->schedule_date)
                ->whereIn('shift_id', $overlappingShiftIds)
                ->whereIn('status', Schedule::ACTIVE_STATUSES)
                ->whereKeyNot($schedule->id)
                ->where(function ($query) use ($employeeId) {
                    $query->where('driver_employee_id', $employeeId)
                        ->orWhereHas('helpers', fn ($helperQuery) => $helperQuery->where('employees.id', $employeeId));
                })
                ->exists();

            if ($conflict) {
                $empName = $this->employeeLabel($employeeId);
                throw ValidationException::withMessages([
                    'change_type' => ["Cruce al {$contextVerb} el {$dateLabel} (turno {$shiftName}): {$empName} ya tiene otra programación activa."],
                ]);
            }
        }

        $vehicleConflict = Schedule::query()
            ->whereDate('schedule_date', $schedule->schedule_date)
            ->whereIn('shift_id', $overlappingShiftIds)
            ->where('vehicle_id', $targetVehicleId)
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->whereKeyNot($schedule->id)
            ->exists();

        if ($vehicleConflict) {
            $vehLabel = $this->vehicleLabel($targetVehicleId);
            throw ValidationException::withMessages([
                'change_type' => ["Cruce al {$contextVerb} el {$dateLabel} (turno {$shiftName}): el vehículo {$vehLabel} ya tiene otra programación activa."],
            ]);
        }
    }

    private function ensureAppliedChangeLogExists(
        Schedule $schedule,
        ScheduleChangeRecord $record,
        array $beforeSnapshot,
        array $afterSnapshot
    ): void {
        $alreadyLogged = $schedule->changeLogs()
            ->get(['id', 'snapshot'])
            ->contains(fn (ScheduleChangeLog $log) => (int) ($log->snapshot['change_record_id'] ?? 0) === (int) $record->id);

        if ($alreadyLogged) {
            return;
        }

        $log = new ScheduleChangeLog([
            'schedule_id' => $schedule->id,
            'user_id' => $record->user_id,
            'action' => 'bulk_changed',
            'change_reason_id' => $record->change_reason_id,
            'reason_detail' => $record->reason_detail,
            'description' => $this->appliedLogDescription(
                $record->change_type,
                $record->before_summary ?? '—',
                $record->after_summary ?? '—',
                $record->full_description
            ),
            'snapshot' => [
                'change_record_id' => $record->id,
                'change_type' => $record->change_type,
                'before' => $beforeSnapshot,
                'after' => $afterSnapshot,
            ],
        ]);
        $log->timestamps = false;
        $log->created_at = $record->created_at;
        $log->updated_at = $record->created_at;
        $log->save();
    }

    private function resolveLegacyEntityId(string $type, array $ids, ?string $summary): ?int
    {
        if ($type === ScheduleChangeRecord::TYPE_SHIFT) {
            if (! empty($ids['shift_id'])) {
                return (int) $ids['shift_id'];
            }
            $summaryText = trim((string) $summary);
            $matched = Shift::all()->first(function (Shift $shift) use ($summaryText) {
                return $this->shiftLabel($shift->id) === $summaryText
                    || str_starts_with($summaryText, $shift->name.' (')
                    || $shift->name === $summaryText;
            });

            return $matched?->id;
        }

        if (in_array($type, [ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT], true)) {
            if (! empty($ids['employee_id'])) {
                return (int) $ids['employee_id'];
            }
            $summaryText = trim((string) $summary);
            $matched = Employee::all()->first(fn (Employee $emp) => trim($emp->names.' '.$emp->last_names) === $summaryText);

            return $matched?->id;
        }

        if ($type === ScheduleChangeRecord::TYPE_VEHICLE) {
            if (! empty($ids['vehicle_id'])) {
                return (int) $ids['vehicle_id'];
            }
            $summaryText = trim((string) $summary);
            $baseSummary = trim((string) preg_replace('/\s*\(Cap\.\s*\d+\)\s*$/u', '', $summaryText));
            $matched = Vehicle::all()->first(function (Vehicle $veh) use ($summaryText, $baseSummary) {
                $base = trim($veh->code.' - '.$veh->name);

                return $this->vehicleLabel($veh->id) === $summaryText || $base === $baseSummary;
            });

            return $matched?->id;
        }

        return null;
    }

    private function appliedLogDescription(string $type, string $beforeSummary, string $afterSummary, ?string $fullDescription): string
    {
        $desc = "Cambio de {$type}: {$beforeSummary} → {$afterSummary}";
        if ($fullDescription) {
            $desc .= " ({$fullDescription})";
        }

        return $desc.'.';
    }

    private function revertedLogDescription(ScheduleChangeRecord $record): string
    {
        $before = $record->after_summary ?? '—';
        $after = $record->before_summary ?? '—';

        return "Reversión de cambio de {$record->change_type}: {$before} → {$after}.";
    }

    private function rawReplaceIds(array $payload, string $side): array
    {
        return match ($payload['change_type']) {
            ScheduleChangeRecord::TYPE_SHIFT => [
                'shift_id' => $side === 'before' ? (int) $payload['replace_shift_id'] : (int) $payload['new_shift_id'],
            ],
            ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT => [
                'employee_id' => $side === 'before' ? (int) $payload['replace_employee_id'] : (int) $payload['new_employee_id'],
            ],
            ScheduleChangeRecord::TYPE_VEHICLE => [
                'vehicle_id' => $side === 'before' ? (int) $payload['replace_vehicle_id'] : (int) $payload['new_vehicle_id'],
            ],
            default => [],
        };
    }

    private function buildSummary(string $type, array $payload, string $side): string
    {
        $key = $side === 'before' ? 'replace' : 'new';

        return match ($type) {
            ScheduleChangeRecord::TYPE_SHIFT => $this->shiftLabel(
                $side === 'before' ? (int) $payload['replace_shift_id'] : (int) $payload['new_shift_id']
            ),
            ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT => $this->employeeLabel(
                $side === 'before' ? (int) $payload['replace_employee_id'] : (int) $payload['new_employee_id']
            ),
            ScheduleChangeRecord::TYPE_VEHICLE => $this->vehicleLabel(
                $side === 'before' ? (int) $payload['replace_vehicle_id'] : (int) $payload['new_vehicle_id']
            ),
            default => '—',
        };
    }

    private function replacePayload(array $payload, string $side): array
    {
        return match ($payload['change_type']) {
            ScheduleChangeRecord::TYPE_SHIFT => [
                'shift' => $this->shiftLabel($side === 'before' ? (int) $payload['replace_shift_id'] : (int) $payload['new_shift_id']),
            ],
            ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT => [
                'employee' => $this->employeeLabel($side === 'before' ? (int) $payload['replace_employee_id'] : (int) $payload['new_employee_id']),
            ],
            ScheduleChangeRecord::TYPE_VEHICLE => [
                'vehicle' => $this->vehicleLabel($side === 'before' ? (int) $payload['replace_vehicle_id'] : (int) $payload['new_vehicle_id']),
            ],
            default => [],
        };
    }

    private function shiftLabel(int $shiftId): string
    {
        $shift = Shift::find($shiftId);
        if (! $shift) {
            return '—';
        }

        return trim($shift->name.' ('.substr((string) $shift->start_time, 0, 8).' - '.substr((string) $shift->end_time, 0, 8).')');
    }

    private function employeeLabel(int $employeeId): string
    {
        $employee = Employee::find($employeeId);

        return $employee ? trim($employee->names.' '.$employee->last_names) : '—';
    }

    private function vehicleLabel(int $vehicleId): string
    {
        $vehicle = Vehicle::find($vehicleId);

        if (! $vehicle) {
            return '—';
        }

        return trim($vehicle->code.' - '.$vehicle->name).' (Cap. '.(int) $vehicle->occupant_capacity.')';
    }
}
