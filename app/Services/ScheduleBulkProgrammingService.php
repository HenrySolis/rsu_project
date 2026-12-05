<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\ScheduleChangeLog;
use App\Models\StaffGroup;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Programación masiva (Avance 05): genera la programación de todos los grupos de personal
 * activos en un rango de fechas, validando disponibilidad (contrato, vacaciones, cruces)
 * antes de guardar.
 */
class ScheduleBulkProgrammingService
{
    public const MAX_RANGE_DAYS = 366;

    public function __construct(private ScheduleAvailabilityService $availability) {}

    /**
     * Feriados registrados dentro del rango (activos e inactivos; los inactivos no afectan la programación).
     *
     * @return array<int, array<string, mixed>>
     */
    public function holidaysBetween(CarbonInterface $start, CarbonInterface $end): array
    {
        return Holiday::query()
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('holiday_date')
            ->get()
            ->map(fn (Holiday $holiday) => [
                'date' => $holiday->holiday_date->toDateString(),
                'date_label' => $holiday->holiday_date->format('d/m/Y'),
                'description' => $holiday->description,
                'status' => $holiday->status,
                'active' => $holiday->status === 'Activo',
            ])
            ->values()
            ->all();
    }

    /**
     * Grupos activos con sus datos precargados (turno, zona, vehículo, conductor, ayudantes).
     *
     * @return array<int, array<string, mixed>>
     */
    public function groupsForRange(CarbonInterface $start, CarbonInterface $end, ?int $shiftId = null): array
    {
        $activeHolidayDates = $this->activeHolidayDatesBetween($start, $end);

        return StaffGroup::query()
            ->with(['shift', 'zone', 'vehicle', 'driver.employeeType', 'helpers.employeeType'])
            ->where('status', 'Activo')
            ->when($shiftId, fn ($query) => $query->where('shift_id', $shiftId))
            ->orderBy('name')
            ->get()
            ->map(function (StaffGroup $group) use ($start, $end, $activeHolidayDates) {
                $dates = $this->resolveGroupTargetDates($start, $end, $group->weekdays ?? [], $activeHolidayDates);

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'shift_id' => $group->shift_id,
                    'shift' => $group->shift?->name,
                    'shift_start' => substr((string) $group->shift?->start_time, 0, 5),
                    'shift_end' => substr((string) $group->shift?->end_time, 0, 5),
                    'zone_id' => $group->zone_id,
                    'zone' => $group->zone?->name,
                    'vehicle' => trim(($group->vehicle?->code ?? '').' - '.($group->vehicle?->name ?? ''), ' -'),
                    'vehicle_capacity' => (int) ($group->vehicle?->occupant_capacity ?? 0),
                    'weekdays' => array_map('intval', $group->weekdays ?? []),
                    'dates_count' => $dates->count(),
                    'driver' => $this->employeeCard($group->driver),
                    'helpers' => $group->helpers->map(fn (Employee $employee) => $this->employeeCard($employee))->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Valida todas las filas (grupos) del rango. No escribe en base de datos.
     *
     * @param  array<int, array<string, mixed>>  $rows  [{staff_group_id, driver_employee_id, helper_ids[]}]
     * @return array<string, mixed>
     */
    public function validateRows(CarbonInterface $start, CarbonInterface $end, array $rows): array
    {
        $groups = StaffGroup::query()
            ->with(['shift', 'zone', 'vehicle'])
            ->whereIn('id', collect($rows)->pluck('staff_group_id')->all())
            ->get()
            ->keyBy('id');

        $activeHolidayDates = $this->activeHolidayDatesBetween($start, $end);
        $results = [];
        $okCount = 0;
        $errorCount = 0;
        $skippedCount = 0;

        // Control de cruces dentro del mismo lote: [employeeId|shiftId][date] => nombre de grupo
        $employeeUsage = [];
        // [vehicleId|shiftId][date] => nombre de grupo
        $vehicleUsage = [];

        foreach ($rows as $row) {
            $group = $groups->get((int) $row['staff_group_id']);
            if (! $group) {
                continue;
            }

            $driverId = (int) ($row['driver_employee_id'] ?? 0);
            $rawHelperIds = collect($row['helper_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();
            $hasDuplicateHelpers = count($rawHelperIds) !== count(array_unique($rawHelperIds));
            $helperIds = array_values(array_unique($rawHelperIds));

            $weekdays = array_map('intval', $group->weekdays ?? []);
            $dates = $this->resolveGroupTargetDates($start, $end, $weekdays, $activeHolidayDates);

            $result = [
                'staff_group_id' => $group->id,
                'group' => $group->name,
                'zone' => $group->zone?->name,
                'shift' => $group->shift?->name,
                'status' => 'ok',
                'dates_count' => $dates->count(),
                'errors' => [],
                'suggestions' => [],
            ];

            if ($dates->isEmpty()) {
                $result['status'] = 'skipped';
                $result['message'] = 'Sin fechas disponibles en el rango según los días del grupo y feriados activos. No se programará.';
                $results[] = $result;
                $skippedCount++;

                continue;
            }

            $errors = $this->structuralErrors($group, $driverId, $helperIds, $hasDuplicateHelpers);

            if ($errors === []) {
                $availability = $this->availability->validate([
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'weekdays' => $weekdays,
                    'target_dates' => $dates,
                    'shift_id' => $group->shift_id,
                    'driver_employee_id' => $driverId,
                    'helper_ids' => $helperIds,
                ]);

                if (! $availability['ok']) {
                    $errors = array_merge($errors, $availability['errors'] ?? []);
                    $result['suggestions'] = $availability['suggestions'] ?? [];
                }

                $errors = array_merge($errors, $this->vehicleConflicts($group, $dates));
                $errors = array_merge($errors, $this->batchConflicts($group, $driverId, $helperIds, $dates, $employeeUsage, $vehicleUsage));
            }

            $errors = $this->deduplicateErrors($errors);

            if ($errors !== []) {
                $result['status'] = 'error';
                $result['errors'] = $errors;
                $errorCount++;
            } else {
                $okCount++;
            }

            $results[] = $result;
        }

        return [
            'ok' => $errorCount === 0 && $okCount > 0,
            'summary' => [
                'groups' => count($results),
                'ok' => $okCount,
                'errors' => $errorCount,
                'skipped' => $skippedCount,
            ],
            'results' => $results,
        ];
    }

    /**
     * Valida y guarda. Si hay inconsistencias no escribe nada.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    public function store(CarbonInterface $start, CarbonInterface $end, array $rows, ?int $userId): array
    {
        $validation = $this->validateRows($start, $end, $rows);

        if (! $validation['ok']) {
            return ['ok' => false, 'validation' => $validation];
        }

        $okRows = collect($validation['results'])->where('status', 'ok')->pluck('staff_group_id')->all();
        $rowsByGroup = collect($rows)->keyBy(fn ($row) => (int) $row['staff_group_id']);
        $groups = StaffGroup::query()->whereIn('id', $okRows)->get()->keyBy('id');
        $batchUuid = (string) Str::uuid();
        $created = 0;

        $activeHolidayDates = $this->activeHolidayDatesBetween($start, $end);

        DB::transaction(function () use ($okRows, $rowsByGroup, $groups, $start, $end, $activeHolidayDates, $batchUuid, $userId, &$created) {
            foreach ($okRows as $groupId) {
                /** @var StaffGroup $group */
                $group = $groups->get($groupId);
                $row = $rowsByGroup->get($groupId);
                $weekdays = array_map('intval', $group->weekdays ?? []);
                $helperIds = collect($row['helper_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
                $driverId = (int) $row['driver_employee_id'];

                foreach ($this->resolveGroupTargetDates($start, $end, $weekdays, $activeHolidayDates) as $date) {
                    $schedule = Schedule::create([
                        'batch_uuid' => $batchUuid,
                        'schedule_date' => $date->toDateString(),
                        'status' => Schedule::STATUS_PROGRAMADO,
                        'staff_group_id' => $group->id,
                        'shift_id' => $group->shift_id,
                        'zone_id' => $group->zone_id,
                        'vehicle_id' => $group->vehicle_id,
                        'driver_employee_id' => $driverId,
                        'weekdays_snapshot' => $weekdays,
                        'observations' => null,
                    ]);
                    $schedule->helpers()->sync($helperIds);

                    ScheduleChangeLog::create([
                        'schedule_id' => $schedule->id,
                        'user_id' => $userId,
                        'action' => 'bulk_created',
                        'description' => 'Programación masiva del '.$start->format('d/m/Y').' al '.$end->format('d/m/Y').'.',
                        'snapshot' => [
                            'status' => $schedule->status,
                            'schedule_date' => $date->toDateString(),
                            'driver_employee_id' => $driverId,
                            'helper_ids' => $helperIds,
                            'batch_uuid' => $batchUuid,
                        ],
                    ]);

                    $created++;
                }
            }
        });

        return [
            'ok' => true,
            'batch_uuid' => $batchUuid,
            'groups' => count($okRows),
            'count' => $created,
            'skipped' => $validation['summary']['skipped'],
            'validation' => $validation,
        ];
    }

    /**
     * @param  array<int>  $helperIds
     * @return array<int, array<string, mixed>>
     */
    private function structuralErrors(StaffGroup $group, int $driverId, array $helperIds, bool $hasDuplicateHelpers = false): array
    {
        $errors = [];

        if ($driverId <= 0 || ! Employee::query()->whereKey($driverId)->exists()) {
            $errors[] = $this->generalError('Seleccione un conductor válido para el grupo.');
        }

        if ($hasDuplicateHelpers) {
            $errors[] = $this->generalError('No repita ayudantes dentro del grupo.');
        }

        if ($driverId > 0 && in_array($driverId, $helperIds, true)) {
            $errors[] = $this->generalError('El conductor no puede repetirse como ayudante.');
        }

        $maxHelpers = max(0, (int) ($group->vehicle?->occupant_capacity ?? 0) - 1);
        if (count($helperIds) > $maxHelpers) {
            $errors[] = $this->generalError('El vehículo admite como máximo '.$maxHelpers.' ayudante(s).');
        }
        if ($maxHelpers > 0 && $helperIds === []) {
            $errors[] = $this->generalError('Registre al menos un ayudante.');
        }
        if ($helperIds !== [] && Employee::query()->whereIn('id', $helperIds)->count() !== count($helperIds)) {
            $errors[] = $this->generalError('Uno de los ayudantes seleccionados ya no existe.');
        }

        return $errors;
    }

    /**
     * @return Collection<string, int>
     */
    private function activeHolidayDatesBetween(CarbonInterface $start, CarbonInterface $end): Collection
    {
        return Holiday::query()
            ->where('status', 'Activo')
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->flip();
    }

    /**
     * Fechas del rango que coinciden con los días configurados del grupo (1=Lun..7=Dom),
     * contabilizando sábados y domingos si el grupo los incluye y excluyendo feriados activos.
     *
     * @param  array<int>  $weekdays
     * @param  Collection<string, int>|null  $activeHolidayDates
     * @return Collection<int, CarbonInterface>
     */
    public function resolveGroupTargetDates(CarbonInterface $start, CarbonInterface $end, array $weekdays, ?Collection $activeHolidayDates = null): Collection
    {
        $allowedWeekdays = collect($weekdays)
            ->map(fn ($day) => (int) $day)
            ->filter(fn ($day) => $day >= 1 && $day <= 7)
            ->unique()
            ->all();

        if ($allowedWeekdays === []) {
            return collect();
        }

        $activeHolidayDates ??= $this->activeHolidayDatesBetween($start, $end);
        $dates = collect();
        $cursor = $start->copy()->startOfDay();
        $limit = $end->copy()->startOfDay();

        while ($cursor->lte($limit)) {
            if (
                in_array($cursor->isoWeekday(), $allowedWeekdays, true)
                && ! $activeHolidayDates->has($cursor->toDateString())
            ) {
                $dates->push($cursor->copy());
            }
            $cursor->addDay();
        }

        return $dates;
    }

    /**
     * @param  array<int, array<string, mixed>>  $errors
     * @return array<int, array<string, mixed>>
     */
    private function deduplicateErrors(array $errors): array
    {
        $seen = [];
        $unique = [];

        foreach ($errors as $error) {
            $key = ($error['employee_id'] ?? '').'|'.($error['message'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $error;
        }

        return $unique;
    }

    /**
     * El mismo vehículo no puede estar en dos programaciones del mismo día y turno.
     *
     * @param  Collection<int, CarbonInterface>  $dates
     * @return array<int, array<string, mixed>>
     */
    private function vehicleConflicts(StaffGroup $group, Collection $dates): array
    {
        $conflicts = Schedule::query()
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->where('vehicle_id', $group->vehicle_id)
            ->where('shift_id', $group->shift_id)
            ->whereIn(DB::raw('date(schedule_date)'), $dates->map(fn (CarbonInterface $date) => $date->toDateString())->all())
            ->orderBy('schedule_date')
            ->pluck('schedule_date');

        if ($conflicts->isEmpty()) {
            return [];
        }

        $formatted = $conflicts->unique()->take(3)->map(fn ($date) => Carbon::parse($date)->format('d/m/Y'))->implode(', ');
        $extra = max(0, $conflicts->unique()->count() - 3);

        return [[
            'type' => 'vehicle',
            'employee_id' => null,
            'employee_name' => null,
            'message' => 'El vehículo ya está programado en el mismo turno en: '.$formatted.($extra > 0 ? ' y '.$extra.' día(s) más' : '').'.',
            'affected_dates' => $conflicts->map(fn ($date) => Carbon::parse($date)->toDateString())->unique()->values()->all(),
        ]];
    }

    /**
     * Cruces entre los propios grupos del lote (aún no guardados).
     *
     * @param  array<int>  $helperIds
     * @param  Collection<int, CarbonInterface>  $dates
     * @param  array<int, array<string, string>>  $employeeUsage
     * @param  array<string, array<string, string>>  $vehicleUsage
     * @return array<int, array<string, mixed>>
     */
    private function batchConflicts(StaffGroup $group, int $driverId, array $helperIds, Collection $dates, array &$employeeUsage, array &$vehicleUsage): array
    {
        $errors = [];
        $dateStrings = $dates->map(fn (CarbonInterface $date) => $date->toDateString())->all();

        $employeeIds = array_values(array_unique(array_filter(array_merge([$driverId], $helperIds), fn ($id) => $id > 0)));
        $people = Employee::query()
            ->whereIn('id', $employeeIds)
            ->get()
            ->keyBy('id');

        foreach ($employeeIds as $employeeId) {
            $employeeKey = $employeeId.'|'.$group->shift_id;
            $clash = [];
            foreach ($dateStrings as $date) {
                if (isset($employeeUsage[$employeeKey][$date])) {
                    $clash[$date] = $employeeUsage[$employeeKey][$date];
                }
            }

            if ($clash !== []) {
                $employee = $people->get($employeeId);
                $errors[] = [
                    'type' => 'batch',
                    'employee_id' => $employeeId,
                    'employee_name' => $employee ? trim($employee->names.' '.$employee->last_names) : null,
                    'message' => 'Está asignado también al grupo "'.collect($clash)->first().'" en el mismo turno y fechas (afecta '.count($clash).' día(s)).',
                    'affected_dates' => array_keys($clash),
                ];
            }

            foreach ($dateStrings as $date) {
                $employeeUsage[$employeeKey][$date] ??= $group->name;
            }
        }

        $vehicleKey = $group->vehicle_id.'|'.$group->shift_id;
        $vehicleClash = [];
        foreach ($dateStrings as $date) {
            if (isset($vehicleUsage[$vehicleKey][$date])) {
                $vehicleClash[$date] = $vehicleUsage[$vehicleKey][$date];
            }
            $vehicleUsage[$vehicleKey][$date] ??= $group->name;
        }
        if ($vehicleClash !== []) {
            $errors[] = [
                'type' => 'vehicle',
                'employee_id' => null,
                'employee_name' => null,
                'message' => 'El vehículo también está en el grupo "'.collect($vehicleClash)->first().'" en el mismo turno y fechas.',
                'affected_dates' => array_keys($vehicleClash),
            ];
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function generalError(string $message): array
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
     * @return array<string, mixed>|null
     */
    private function employeeCard(?Employee $employee): ?array
    {
        if (! $employee) {
            return null;
        }

        $employee->loadMissing('employeeType');

        return [
            'id' => $employee->id,
            'full_name' => trim($employee->names.' '.$employee->last_names),
            'dni' => $employee->dni,
            'role' => $employee->employeeType?->name ?? 'Personal',
        ];
    }
}
