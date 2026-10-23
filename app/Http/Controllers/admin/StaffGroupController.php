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
        $staffGroup->update([
            'status' => $staffGroup->status === 'Activo' ? 'Inactivo' : 'Activo',
        ]);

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
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('staff_groups', 'name')->ignore($staffGroup?->id)],
            'shift_id' => ['required', 'exists:shifts,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_employee_id' => ['required', 'exists:employees,id'],
            'helper_ids' => ['nullable', 'array'],
            'helper_ids.*' => ['integer', 'distinct', 'exists:employees,id'],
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
            'weekdays.required' => 'Seleccione al menos un día de la semana.',
            'weekdays.min' => 'Seleccione al menos un día de la semana.',
        ]);

        $helperIds = collect($validated['helper_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (in_array((int) $validated['driver_employee_id'], $helperIds, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'helper_ids' => ['El conductor no puede repetirse como ayudante.'],
            ]);
        }

        $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);
        $maxHelpers = max(0, (int) $vehicle->occupant_capacity - 1);

        if (count($helperIds) > $maxHelpers) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'helper_ids' => ['El vehículo seleccionado admite como máximo '.$maxHelpers.' ayudante(s).'],
            ]);
        }

        if ($maxHelpers > 0 && $helperIds === []) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'helper_ids' => ['Registre al menos un ayudante para este vehículo.'],
            ]);
        }

        $validated['weekdays'] = collect($validated['weekdays'])
            ->map(fn ($day) => (int) $day)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $validated['helper_ids'] = $helperIds;

        return $validated;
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
