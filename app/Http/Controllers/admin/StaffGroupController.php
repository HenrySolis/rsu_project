<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Shift;
use App\Models\StaffGroup;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffGroupController extends Controller
{
    private const WEEKDAY_LABELS = [
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
        7 => 'Dom',
    ];

    private const WEEKDAY_FORM_LABELS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $groups = StaffGroup::with(['shift', 'zone', 'vehicle', 'driver', 'helpers'])
                ->orderBy('name')
                ->get()
                ->map(fn (StaffGroup $group) => $this->payload($group));

            return response()->json(['data' => $groups]);
        }

        return view('admin.staff-groups.index');
    }

    public function create()
    {
        return view('admin.staff-groups.create', $this->formViewData());
    }

    public function searchEmployees(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(['conductor', 'helper'])],
            'exclude' => ['nullable', 'string', 'max:500'],
        ]);

        $term = trim($validated['q'] ?? '');
        $excludeIds = collect(explode(',', $validated['exclude'] ?? ''))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $query = $validated['role'] === 'conductor'
            ? $this->driverQuery()
            : $this->helperQuery();

        if ($term !== '') {
            $query->where(function ($builder) use ($term) {
                $builder->where('dni', 'like', '%'.$term.'%')
                    ->orWhere('names', 'like', '%'.$term.'%')
                    ->orWhere('last_names', 'like', '%'.$term.'%')
                    ->orWhereRaw("names || ' ' || last_names LIKE ?", ['%'.$term.'%']);
            });
        }

        if ($excludeIds !== []) {
            $query->whereNotIn('id', $excludeIds);
        }

        $employees = $query
            ->with('employeeType:id,name')
            ->limit(12)
            ->get()
            ->map(fn (Employee $employee) => $this->employeeCard($employee))
            ->values();

        return response()->json(['data' => $employees]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateGroup($request);

        if ($conflictResponse = $this->activeConflictResponse($validated)) {
            return $conflictResponse;
        }

        $helperIds = $validated['helper_ids'];
        unset($validated['helper_ids']);

        $group = StaffGroup::create($validated);
        $group->helpers()->sync($helperIds);

        return response()->json([
            'message' => 'Grupo de personal registrado correctamente.',
            'group' => $this->payload($group->fresh(['shift', 'zone', 'vehicle', 'driver', 'helpers'])),
        ]);
    }

    public function edit(StaffGroup $staffGroup)
    {
        $staffGroup->load(['helpers']);

        $staffGroup->load(['driver.employeeType', 'helpers.employeeType']);

        return view('admin.staff-groups.edit', $this->formViewData($staffGroup));
    }

    public function update(Request $request, StaffGroup $staffGroup)
    {
        $validated = $this->validateGroup($request, $staffGroup);

        if ($conflictResponse = $this->activeConflictResponse($validated, $staffGroup)) {
            return $conflictResponse;
        }

        $helperIds = $validated['helper_ids'];
        unset($validated['helper_ids']);

        $staffGroup->update($validated);
        $staffGroup->helpers()->sync($helperIds);

        return response()->json([
            'message' => 'Grupo de personal actualizado correctamente.',
            'group' => $this->payload($staffGroup->fresh(['shift', 'zone', 'vehicle', 'driver', 'helpers'])),
        ]);
    }

    public function destroy(StaffGroup $staffGroup)
    {
        $staffGroup->delete();

        return response()->json(['message' => 'Grupo de personal eliminado correctamente.']);
    }

    public function toggleStatus(StaffGroup $staffGroup)
    {
        $nextStatus = $staffGroup->status === 'Activo' ? 'Inactivo' : 'Activo';

        if ($nextStatus === 'Activo') {
            $conflicts = $this->findActiveConflicts(
                (int) $staffGroup->zone_id,
                (int) $staffGroup->shift_id,
                $this->normalizeWeekdays($staffGroup->weekdays ?? []),
                $staffGroup->id
            );

            if ($conflicts !== []) {
                $message = $this->formatConflictMessage($conflicts);

                return response()->json([
                    'message' => $message,
                    'errors' => ['status' => [$message]],
                    'conflict' => [
                        'can_save_as_inactive' => false,
                        'items' => $conflicts,
                    ],
                ], 422);
            }
        }

        $staffGroup->update(['status' => $nextStatus]);

        return response()->json([
            'message' => $staffGroup->status === 'Activo'
                ? 'Grupo activado para usar en programaciones.'
                : 'Grupo desactivado.',
            'group' => $this->payload($staffGroup->fresh(['shift', 'zone', 'vehicle', 'driver', 'helpers'])),
        ]);
    }

    private function formViewData(?StaffGroup $staffGroup = null): array
    {
        $selectedDriver = $staffGroup?->driver
            ? $this->employeeCard($staffGroup->driver)
            : null;

        $selectedHelpers = $staffGroup
            ? $staffGroup->helpers->map(fn (Employee $employee) => $this->employeeCard($employee))->values()->all()
            : [];

        return array_merge($this->formOptions(), [
            'staffGroup' => $staffGroup,
            'selectedWeekdays' => $staffGroup?->weekdays ?? [],
            'formBootstrap' => [
                'searchUrl' => route('admin.staff-groups.employees.search'),
                'selectedDriver' => $selectedDriver,
                'selectedHelpers' => $selectedHelpers,
            ],
        ]);
    }

    private function formOptions(): array
    {
        return [
            'shifts' => Shift::orderBy('name')->get(['id', 'name']),
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'vehicles' => Vehicle::orderBy('code')->get(['id', 'code', 'name', 'occupant_capacity']),
            'weekdayFormLabels' => self::WEEKDAY_FORM_LABELS,
        ];
    }

    private function driverQuery()
    {
        $conductorTypeIds = EmployeeType::query()
            ->whereRaw('LOWER(name) = ?', ['conductor'])
            ->pluck('id');

        return Employee::query()
            ->where('status', 'Activo')
            ->when($conductorTypeIds->isNotEmpty(), fn ($query) => $query->whereIn('employee_type_id', $conductorTypeIds))
            ->orderBy('last_names')
            ->orderBy('names');
    }

    private function helperQuery()
    {
        $conductorTypeIds = EmployeeType::query()
            ->whereRaw('LOWER(name) = ?', ['conductor'])
            ->pluck('id');

        return Employee::query()
            ->where('status', 'Activo')
            ->when($conductorTypeIds->isNotEmpty(), fn ($query) => $query->whereNotIn('employee_type_id', $conductorTypeIds))
            ->orderBy('last_names')
            ->orderBy('names');
    }

    private function employeeCard(Employee $employee): array
    {
        $employee->loadMissing('employeeType');

        return [
            'id' => $employee->id,
            'full_name' => trim($employee->names.' '.$employee->last_names),
            'dni' => $employee->dni,
            'role' => $employee->employeeType?->name ?? 'Personal',
        ];
    }

    private function validateGroup(Request $request, ?StaffGroup $staffGroup = null): array
    {
        // Filtrar slots de ayudantes vacíos antes de validar tipos/enteros para evitar mensajes repetidos
        $rawHelperIds = $request->input('helper_ids', []);
        if (is_array($rawHelperIds)) {
            $filteredHelpers = array_values(array_filter(
                $rawHelperIds,
                static fn ($id) => $id !== null && $id !== ''
            ));
            $request->merge(['helper_ids' => $filteredHelpers]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('staff_groups', 'name')->ignore($staffGroup?->id)],
            'shift_id' => ['required', 'exists:shifts,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_employee_id' => ['required', 'exists:employees,id'],
            'helper_ids' => ['nullable', 'array'],
            'helper_ids.*' => ['integer', 'exists:employees,id'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', Rule::in(array_keys(self::WEEKDAY_LABELS))],
            'status' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ], [
            'name.required' => 'Ingrese el nombre del grupo.',
            'name.unique' => 'Ya existe un grupo con ese nombre.',
            'shift_id.required' => 'Seleccione el turno.',
            'zone_id.required' => 'Seleccione la zona.',
            'vehicle_id.required' => 'Seleccione el vehículo.',
            'driver_employee_id.required' => 'Seleccione el conductor.',
            'helper_ids.*.integer' => 'Uno de los ayudantes seleccionados no es válido.',
            'helper_ids.*.exists' => 'Uno de los ayudantes seleccionados ya no existe.',
            'weekdays.required' => 'Seleccione al menos un día de la semana.',
            'weekdays.min' => 'Seleccione al menos un día de la semana.',
        ]);

        $rawValidatedHelpers = array_values(array_filter(
            array_map('intval', $validated['helper_ids'] ?? []),
            static fn (int $id) => $id > 0
        ));

        if (count($rawValidatedHelpers) !== count(array_unique($rawValidatedHelpers))) {
            throw ValidationException::withMessages([
                'helper_ids' => ['No se puede asignar a la misma persona repetida dentro del grupo.'],
            ]);
        }

        $helperIds = $rawValidatedHelpers;

        if (in_array((int) $validated['driver_employee_id'], $helperIds, true)) {
            throw ValidationException::withMessages([
                'helper_ids' => ['El conductor no puede repetirse como ayudante.'],
            ]);
        }

        $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);
        $requiredHelpers = max(0, (int) $vehicle->occupant_capacity - 1);
        $assignedCount = count($helperIds);

        if ($assignedCount < $requiredHelpers) {
            $missing = $requiredHelpers - $assignedCount;
            $message = $missing === 1
                ? 'Falta asignar 1 ayudante para completar la capacidad del vehículo.'
                : "Faltan asignar {$missing} ayudantes para completar la capacidad del vehículo.";

            throw ValidationException::withMessages([
                'helper_ids' => [$message],
            ]);
        }

        if ($assignedCount > $requiredHelpers) {
            throw ValidationException::withMessages([
                'helper_ids' => ["El vehículo seleccionado admite como máximo {$requiredHelpers} ayudante".($requiredHelpers === 1 ? '' : 's').'.'],
            ]);
        }

        $validated['weekdays'] = $this->normalizeWeekdays($validated['weekdays']);
        $validated['helper_ids'] = $helperIds;

        return $validated;
    }

    private function normalizeWeekdays(array $weekdays): array
    {
        return collect($weekdays)
            ->map(fn ($day) => (int) $day)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function activeConflictResponse(array $validated, ?StaffGroup $staffGroup = null)
    {
        if ($validated['status'] !== 'Activo') {
            return null;
        }

        $conflicts = $this->findActiveConflicts(
            (int) $validated['zone_id'],
            (int) $validated['shift_id'],
            $validated['weekdays'],
            $staffGroup?->id
        );

        if ($conflicts === []) {
            return null;
        }

        // Si el grupo ya estaba Inactivo y se intenta pasar a Activo en Editar, se bloquea directamente
        $canSaveAsInactive = $staffGroup === null || $staffGroup->status === 'Activo';
        $message = $this->formatConflictMessage($conflicts);

        return response()->json([
            'message' => $message,
            'errors' => ['status' => [$message]],
            'conflict' => [
                'can_save_as_inactive' => $canSaveAsInactive,
                'items' => $conflicts,
            ],
        ], 422);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function findActiveConflicts(int $zoneId, int $shiftId, array $weekdays, ?int $ignoreGroupId = null): array
    {
        $candidates = StaffGroup::query()
            ->with(['zone:id,name', 'shift:id,name'])
            ->where('status', 'Activo')
            ->where('zone_id', $zoneId)
            ->where('shift_id', $shiftId)
            ->when($ignoreGroupId, fn ($query) => $query->whereKeyNot($ignoreGroupId))
            ->orderBy('name')
            ->get();

        $conflicts = [];
        foreach ($candidates as $candidate) {
            $candidateDays = $this->normalizeWeekdays($candidate->weekdays ?? []);
            $overlappingDays = array_values(array_intersect($weekdays, $candidateDays));
            sort($overlappingDays);

            if ($overlappingDays === []) {
                continue;
            }

            $dayLabels = array_map(
                fn (int $day) => self::WEEKDAY_FORM_LABELS[$day] ?? (string) $day,
                $overlappingDays
            );

            $conflicts[] = [
                'group_id' => $candidate->id,
                'group_name' => $candidate->name,
                'zone_name' => $candidate->zone?->name ?? 'Zona',
                'shift_name' => $candidate->shift?->name ?? 'Turno',
                'days' => $overlappingDays,
                'day_labels' => $dayLabels,
                'days_text' => implode(', ', $dayLabels),
            ];
        }

        return $conflicts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $conflicts
     */
    private function formatConflictMessage(array $conflicts): string
    {
        $parts = array_map(function (array $conflict) {
            return "Grupo \"{$conflict['group_name']}\" (Zona: {$conflict['zone_name']}, Turno: {$conflict['shift_name']}, Días que se cruzan: {$conflict['days_text']})";
        }, $conflicts);

        return 'Ya existe otro grupo activo con la misma Zona, Turno y días en común: '.implode('; ', $parts).'.';
    }

    private function payload(StaffGroup $group): array
    {
        $weekdays = collect($group->weekdays ?? [])
            ->map(fn ($day) => (int) $day)
            ->sort()
            ->values();

        return [
            'id' => $group->id,
            'name' => $group->name,
            'shift' => $group->shift?->name,
            'shift_id' => $group->shift_id,
            'zone' => $group->zone?->name,
            'zone_id' => $group->zone_id,
            'vehicle' => $group->vehicle?->code,
            'vehicle_label' => trim(($group->vehicle?->code ?? '').' · '.($group->vehicle?->name ?? '')),
            'vehicle_id' => $group->vehicle_id,
            'driver' => trim(($group->driver?->names ?? '').' '.($group->driver?->last_names ?? '')),
            'driver_employee_id' => $group->driver_employee_id,
            'helpers' => $group->helpers->map(fn (Employee $employee) => trim($employee->names.' '.$employee->last_names))->values()->all(),
            'helper_ids' => $group->helpers->pluck('id')->values()->all(),
            'weekdays' => $weekdays->all(),
            'weekday_labels' => $weekdays->map(fn (int $day) => self::WEEKDAY_LABELS[$day] ?? (string) $day)->all(),
            'status' => $group->status,
            'created_at' => $group->created_at?->format('d/m/Y H:i'),
        ];
    }
}
