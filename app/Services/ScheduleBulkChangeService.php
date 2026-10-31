<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\ScheduleChangeRecord;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class ScheduleBulkChangeService
{
    public function apply(array $payload, ?User $user): ScheduleChangeRecord
    {
        return DB::transaction(function () use ($payload, $user) {
            $schedules = $this->matchingSchedules($payload);
            $affectedIds = [];
            $beforeSamples = [];
            $afterSamples = [];

            foreach ($schedules as $schedule) {
                $before = $this->scheduleSnapshot($schedule);
                $changed = $this->applyChangeToSchedule($schedule, $payload);

                if (! $changed) {
                    continue;
                }

                $schedule->refresh()->load(['shift', 'vehicle', 'driver', 'helpers']);
                $after = $this->scheduleSnapshot($schedule);
                $affectedIds[] = $schedule->id;
                $beforeSamples[] = $before;
                $afterSamples[] = $after;
            }

            $beforeSummary = $this->buildSummary($payload['change_type'], $payload, 'before');
            $afterSummary = $this->buildSummary($payload['change_type'], $payload, 'after');

            return ScheduleChangeRecord::create([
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
                ],
                'after_data' => [
                    'samples' => array_slice($afterSamples, 0, 3),
                    'replace' => $this->replacePayload($payload, 'after'),
                ],
                'affected_schedule_ids' => $affectedIds,
                'affected_count' => count($affectedIds),
            ]);
        });
    }

    private function matchingSchedules(array $payload)
    {
        return Schedule::query()
            ->with(['shift', 'vehicle', 'driver', 'helpers'])
            ->whereDate('schedule_date', '>=', $payload['start_date'])
            ->whereDate('schedule_date', '<=', $payload['end_date'])
            ->whereIn('status', [Schedule::STATUS_PROGRAMADO, Schedule::STATUS_FINALIZADO])
            ->when(! empty($payload['zone_ids']), fn ($q) => $q->whereIn('zone_id', $payload['zone_ids']))
            ->get();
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

        return $vehicle ? trim($vehicle->code.' - '.$vehicle->name) : '—';
    }
}
