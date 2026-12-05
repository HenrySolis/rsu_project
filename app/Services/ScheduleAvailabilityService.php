<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\VacationRequest;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ScheduleAvailabilityService
{
    public function __construct(private ProgramacionService $programacionService) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(array $input): array
    {
        $start = Carbon::parse($input['start_date'])->startOfDay();
        $end = Carbon::parse($input['end_date'])->startOfDay();

        if ($end->lt($start)) {
            return $this->failure([
                $this->genericError('La fecha de fin debe ser mayor o igual a la fecha de inicio.'),
            ]);
        }

        $weekdays = collect($input['weekdays'] ?? [])
            ->map(fn ($day) => (int) $day)
            ->unique()
            ->values()
            ->all();

        $targetDates = ! empty($input['target_dates'])
            ? collect($input['target_dates'])->map(function ($date) {
                return $date instanceof CarbonInterface
                    ? $date->copy()->startOfDay()
                    : Carbon::parse((string) $date)->startOfDay();
            })->values()
            : $this->resolveTargetDates($start, $end, $weekdays);

        if ($targetDates->isEmpty()) {
            return $this->failure([
                $this->genericError('No hay fechas laborables en el rango seleccionado según los días marcados y feriados.'),
            ], $targetDates);
        }

        $driverId = (int) ($input['driver_employee_id'] ?? 0);
        $shiftId = (int) ($input['shift_id'] ?? 0);
        $helperIds = collect($input['helper_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $excludeScheduleIds = collect($input['exclude_schedule_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        $errors = [];
        $suggestions = [];
        $employees = Employee::query()
            ->with('employeeType:id,name')
            ->whereIn('id', array_merge([$driverId], $helperIds))
            ->get()
            ->keyBy('id');

        foreach (array_merge([$driverId], $helperIds) as $employeeId) {
            if ($employeeId <= 0) {
                continue;
            }

            $employee = $employees->get($employeeId);
            if (! $employee) {
                $errors[] = $this->genericError('Uno de los trabajadores seleccionados ya no existe.');
                continue;
            }

            $blockedDates = $targetDates->filter(function (CarbonInterface $date) use ($employeeId, $shiftId, $excludeScheduleIds) {
                return $this->isEmployeeBlockedOnDate($employeeId, $date, $shiftId, $excludeScheduleIds);
            })->values();

            if ($blockedDates->isEmpty()) {
                continue;
            }

            $vacationDates = $blockedDates->filter(fn (CarbonInterface $date) => $this->hasApprovedVacation($employeeId, $date));
            if ($vacationDates->isNotEmpty()) {
                $errors[] = $this->employeeError(
                    $employee,
                    'Tiene vacaciones aprobadas para la fecha '.$vacationDates->first()->format('d/m/Y').' (afecta '.$this->formatAffectedDates($vacationDates).')',
                    'vacation',
                    $vacationDates
                );
                $replacement = $this->suggestReplacement($employee, $vacationDates, $shiftId, $excludeScheduleIds, array_merge([$driverId], $helperIds));
                if ($replacement) {
                    $suggestions[] = $replacement;
                }
                continue;
            }

            $contractDates = $blockedDates->filter(fn (CarbonInterface $date) => ! $this->hasActiveContract($employeeId, $date));
            if ($contractDates->isNotEmpty()) {
                $errors[] = $this->employeeError(
                    $employee,
                    'Empleado no disponible por razones de contrato (afecta '.$this->formatAffectedDates($contractDates).')',
                    'contract',
                    $contractDates
                );
                $replacement = $this->suggestReplacement($employee, $contractDates, $shiftId, $excludeScheduleIds, array_merge([$driverId], $helperIds));
                if ($replacement) {
                    $suggestions[] = $replacement;
                }
                continue;
            }

            $conflictDates = $blockedDates->filter(fn (CarbonInterface $date) => $this->hasScheduleConflict($employeeId, $date, $shiftId, $excludeScheduleIds));
            if ($conflictDates->isNotEmpty()) {
                $errors[] = $this->employeeError(
                    $employee,
                    'Ya tiene otra programación en las fechas indicadas (afecta '.$this->formatAffectedDates($conflictDates).')',
                    'conflict',
                    $conflictDates
                );
                $replacement = $this->suggestReplacement($employee, $conflictDates, $shiftId, $excludeScheduleIds, array_merge([$driverId], $helperIds));
                if ($replacement) {
                    $suggestions[] = $replacement;
                }
            }
        }

        if ($errors !== []) {
            return $this->failure($errors, $targetDates, $suggestions);
        }

        return [
            'ok' => true,
            'message' => 'Todo está correcto. Puede guardar la programación.',
            'target_dates' => $targetDates->map(fn (CarbonInterface $date) => $date->toDateString())->values()->all(),
            'errors' => [],
            'suggestions' => [],
        ];
    }

    /**
     * @param  array<int>  $weekdays
     * @return Collection<int, CarbonInterface>
     */
    public function resolveTargetDates(CarbonInterface $start, CarbonInterface $end, array $weekdays): Collection
    {
        $dates = collect();
        $cursor = $start->copy();
        $allowedWeekdays = collect($weekdays)->map(fn ($day) => (int) $day)->all();

        while ($cursor->lte($end)) {
            if (in_array($cursor->isoWeekday(), $allowedWeekdays, true) && $this->programacionService->canScheduleOn($cursor)) {
                $dates->push($cursor->copy());
            }
            $cursor->addDay();
        }

        return $dates;
    }

    private function isEmployeeBlockedOnDate(int $employeeId, CarbonInterface $date, int $shiftId, array $excludeScheduleIds): bool
    {
        if ($this->hasApprovedVacation($employeeId, $date)) {
            return true;
        }

        if (! $this->hasActiveContract($employeeId, $date)) {
            return true;
        }

        return $this->hasScheduleConflict($employeeId, $date, $shiftId, $excludeScheduleIds);
    }

    private function hasApprovedVacation(int $employeeId, CarbonInterface $date): bool
    {
        return VacationRequest::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'Aprobada')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
    }

    private function hasActiveContract(int $employeeId, CarbonInterface $date): bool
    {
        return Contract::query()
            ->where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date);
            })
            ->exists();
    }

    private function hasScheduleConflict(int $employeeId, CarbonInterface $date, int $shiftId, array $excludeScheduleIds): bool
    {
        $overlappingShiftIds = Shift::overlappingIds($shiftId);

        return Schedule::query()
            ->whereDate('schedule_date', $date)
            ->when($overlappingShiftIds !== [], fn ($query) => $query->whereIn('shift_id', $overlappingShiftIds))
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->when($excludeScheduleIds !== [], fn ($query) => $query->whereNotIn('id', $excludeScheduleIds))
            ->where(function ($query) use ($employeeId) {
                $query->where('driver_employee_id', $employeeId)
                    ->orWhereHas('helpers', fn ($helperQuery) => $helperQuery->where('employees.id', $employeeId));
            })
            ->exists();
    }

    /**
     * @param  Collection<int, CarbonInterface>  $dates
     */
    private function suggestReplacement(Employee $employee, Collection $dates, int $shiftId, array $excludeScheduleIds, array $excludeEmployeeIds): ?array
    {
        $role = strtolower($employee->employeeType?->name ?? '');
        $isDriver = $role === 'conductor';

        $conductorTypeIds = EmployeeType::query()
            ->whereRaw('LOWER(name) = ?', ['conductor'])
            ->pluck('id');

        $candidates = Employee::query()
            ->with('employeeType:id,name')
            ->where('status', 'Activo')
            ->whereNotIn('id', array_merge($excludeEmployeeIds, [$employee->id]))
            ->when($isDriver && $conductorTypeIds->isNotEmpty(), fn ($query) => $query->whereIn('employee_type_id', $conductorTypeIds))
            ->when(! $isDriver && $conductorTypeIds->isNotEmpty(), fn ($query) => $query->whereNotIn('employee_type_id', $conductorTypeIds))
            ->orderBy('last_names')
            ->limit(20)
            ->get();

        foreach ($candidates as $candidate) {
            $blocked = $dates->first(fn (CarbonInterface $date) => $this->isEmployeeBlockedOnDate($candidate->id, $date, $shiftId, $excludeScheduleIds));
            if ($blocked) {
                continue;
            }

            return [
                'message' => 'Sugerencia: Reemplazar a '.trim($employee->names.' '.$employee->last_names).' con '.trim($candidate->names.' '.$candidate->last_names),
                'replace_employee_id' => $employee->id,
                'replace_employee_name' => trim($employee->names.' '.$employee->last_names),
                'with_employee_id' => $candidate->id,
                'with_employee_name' => trim($candidate->names.' '.$candidate->last_names),
            ];
        }

        return null;
    }

    /**
     * @param  Collection<int, CarbonInterface>  $dates
     */
    private function formatAffectedDates(Collection $dates): string
    {
        $formatted = $dates->take(3)->map(fn (CarbonInterface $date) => $date->format('d/m/Y'))->values()->all();
        $extra = max(0, $dates->count() - 3);

        if ($extra > 0) {
            return implode(', ', $formatted).' y '.$extra.' día'.($extra === 1 ? '' : 's').' más';
        }

        return implode(', ', $formatted);
    }

    private function employeeError(Employee $employee, string $message, string $type, Collection $dates): array
    {
        return [
            'type' => $type,
            'employee_id' => $employee->id,
            'employee_name' => trim($employee->names.' '.$employee->last_names),
            'message' => $message,
            'affected_dates' => $dates->map(fn (CarbonInterface $date) => $date->toDateString())->values()->all(),
        ];
    }

    private function genericError(string $message): array
    {
        return [
            'type' => 'general',
            'employee_id' => null,
            'employee_name' => null,
            'message' => $message,
            'affected_dates' => [],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $errors
     * @param  Collection<int, CarbonInterface>|null  $targetDates
     * @param  array<int, array<string, mixed>>  $suggestions
     * @return array<string, mixed>
     */
    private function failure(array $errors, ?Collection $targetDates = null, array $suggestions = []): array
    {
        return [
            'ok' => false,
            'message' => 'Hay errores que corregir',
            'target_dates' => ($targetDates ?? collect())->map(fn (CarbonInterface $date) => $date->toDateString())->values()->all(),
            'errors' => $errors,
            'suggestions' => $suggestions,
        ];
    }
}
