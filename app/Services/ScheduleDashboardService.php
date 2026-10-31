<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Schedule;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ScheduleDashboardService
{
    public function build(CarbonInterface $date, ?int $shiftId = null): array
    {
        $schedules = Schedule::query()
            ->with(['zone', 'shift', 'vehicle', 'driver', 'helpers', 'staffGroup'])
            ->whereDate('schedule_date', $date)
            ->whereIn('status', [Schedule::STATUS_PROGRAMADO, Schedule::STATUS_FINALIZADO])
            ->when($shiftId, fn ($query) => $query->where('shift_id', $shiftId))
            ->get();

        $zones = $schedules->groupBy('zone_id')->map(function (Collection $zoneSchedules) use ($date) {
            $first = $zoneSchedules->first();
            $totalPresent = 0;
            $totalMissing = 0;
            $scheduleRows = [];

            foreach ($zoneSchedules as $schedule) {
                $staffStats = $this->staffStatsForSchedule($schedule, $date);
                $totalPresent += $staffStats['present'];
                $totalMissing += $staffStats['missing'];
                $scheduleRows[] = array_merge($staffStats, [
                    'schedule_id' => $schedule->id,
                    'shift' => $schedule->shift?->name,
                    'group' => $schedule->staffGroup?->name ?? '—',
                    'vehicle' => trim(($schedule->vehicle?->code ?? '').' · '.($schedule->vehicle?->name ?? '')),
                ]);
            }

            $isComplete = $totalMissing === 0 && $zoneSchedules->isNotEmpty();

            return [
                'zone_id' => $first->zone_id,
                'zone_name' => $first->zone?->name ?? 'Sin zona',
                'is_complete' => $isComplete,
                'present' => $totalPresent,
                'missing' => $totalMissing,
                'schedules_count' => $zoneSchedules->count(),
                'schedules' => $scheduleRows,
                'primary_schedule_id' => $zoneSchedules->first()?->id,
            ];
        })->values();

        $totalMissingStaff = $zones->sum('missing');
        $incompleteZones = $zones->where('is_complete', false)->count();
        $completeZones = $zones->where('is_complete', true)->count();

        return [
            'date' => $date->toDateString(),
            'stats' => [
                'total' => $schedules->count(),
                'complete' => $completeZones,
                'incomplete' => $incompleteZones,
                'missing_staff' => $totalMissingStaff,
            ],
            'zones' => $zones->all(),
        ];
    }

    public function staffStatsForSchedule(Schedule $schedule, CarbonInterface $date): array
    {
        $employeeIds = collect([$schedule->driver_employee_id])
            ->merge($schedule->helpers->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $presentIds = Attendance::query()
            ->whereDate('date', $date)
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'Presente')
            ->pluck('employee_id')
            ->unique();

        $assigned = $employeeIds->count();
        $present = $employeeIds->intersect($presentIds)->count();
        $missing = max(0, $assigned - $present);

        $missingEmployees = $schedule->driver && ! $presentIds->contains($schedule->driver_employee_id)
            ? collect([$this->employeeBrief($schedule->driver, 'Conductor')])
            : collect();

        foreach ($schedule->helpers as $helper) {
            if (! $presentIds->contains($helper->id)) {
                $missingEmployees->push($this->employeeBrief($helper, 'Ayudante'));
            }
        }

        return [
            'assigned' => $assigned,
            'present' => $present,
            'missing' => $missing,
            'missing_employees' => $missingEmployees->values()->all(),
            'is_complete' => $missing === 0,
        ];
    }

    private function employeeBrief($employee, string $role): array
    {
        return [
            'id' => $employee->id,
            'full_name' => trim($employee->names.' '.$employee->last_names),
            'dni' => $employee->dni,
            'role' => $role,
        ];
    }
}
