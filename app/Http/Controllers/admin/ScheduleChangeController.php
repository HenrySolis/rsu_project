<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ChangeReason;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleChangeRecord;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use App\Services\ScheduleBulkChangeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleChangeController extends Controller
{
    public function __construct(private ScheduleBulkChangeService $bulkChangeService) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ScheduleChangeRecord::with(['user', 'changeReason'])
                ->orderByDesc('created_at');

            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->input('start_date'));
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->input('end_date'));
            }
            if ($request->filled('change_type') && $request->input('change_type') !== 'all') {
                $query->where('change_type', $request->input('change_type'));
            }

            $rows = $query->get()->map(fn (ScheduleChangeRecord $record) => [
                'id' => $record->id,
                'change_type' => $record->change_type,
                'created_at' => $record->created_at?->format('d/m/Y H:i'),
                'before_summary' => $record->before_summary,
                'after_summary' => $record->after_summary,
                'performed_by' => $record->user?->name ?? 'Sistema',
                'performed_email' => $record->user?->email ?? '',
            ]);

            return response()->json(['data' => $rows]);
        }

        return view('admin.schedule-changes.index');
    }

    public function create(Request $request)
    {
        if ($request->boolean('context')) {
            return response()->json($this->buildChangeContext($request));
        }

        return view('admin.schedule-changes.create', $this->formOptions());
    }

    public function preview(Request $request)
    {
        $validated = $this->validateBulkPayload($request);

        return response()->json([
            'summary' => $this->buildPreviewSummary($validated),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateBulkPayload($request);
        $record = $this->bulkChangeService->apply($validated, $request->user());

        if ($record->affected_count === 0) {
            return response()->json([
                'message' => 'No se encontraron programaciones que coincidan con los criterios del cambio.',
            ], 422);
        }

        return response()->json([
            'message' => 'Cambio masivo aplicado a '.$record->affected_count.' programación(es).',
            'record_id' => $record->id,
        ]);
    }

    public function show(ScheduleChangeRecord $scheduleChange)
    {
        $scheduleChange->load(['user', 'changeReason']);

        return view('admin.schedule-changes.show', compact('scheduleChange'));
    }

    public function destroy(ScheduleChangeRecord $scheduleChange, Request $request)
    {
        $revertedCount = $this->bulkChangeService->revert($scheduleChange, $request->user());

        return response()->json([
            'message' => 'Cambio revertido y registro eliminado correctamente ('.$revertedCount.' programación(es) restaurada(s)).',
        ]);
    }

    private function formOptions(): array
    {
        return [
            'reasons' => ChangeReason::orderBy('name')->get(['id', 'name']),
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'shifts' => Shift::orderBy('name')->get(['id', 'name', 'start_time', 'end_time']),
            'vehicles' => Vehicle::orderBy('code')->get(['id', 'code', 'name', 'occupant_capacity']),
            'employees' => Employee::query()
                ->with('employeeType:id,name')
                ->where('status', 'Activo')
                ->orderBy('last_names')
                ->get(['id', 'dni', 'names', 'last_names', 'employee_type_id'])
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'dni' => $employee->dni,
                    'names' => $employee->names,
                    'last_names' => $employee->last_names,
                    'role' => $employee->employeeType?->name ?? 'Personal',
                    'is_driver' => mb_strtolower($employee->employeeType?->name ?? '') === 'conductor',
                ])
                ->values(),
            'changeTypes' => [
                ScheduleChangeRecord::TYPE_SHIFT => 'Cambio de Turno',
                ScheduleChangeRecord::TYPE_DRIVER => 'Cambio de Conductor',
                ScheduleChangeRecord::TYPE_OCCUPANT => 'Cambio de Ocupante',
                ScheduleChangeRecord::TYPE_VEHICLE => 'Cambio de Vehículo',
            ],
        ];
    }

    private function buildChangeContext(Request $request): array
    {
        $startDate = $request->input('start_date') ?: now()->startOfMonth()->toDateString();
        $endDate = $request->input('end_date') ?: $startDate;
        if ($endDate < $startDate) {
            $endDate = $startDate;
        }

        $zoneIds = collect($request->input('zone_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $shiftId = (int) $request->input('shift_id', 0);

        $baseSchedules = Schedule::query()
            ->with([
                'shift:id,name,start_time,end_time',
                'zone:id,name',
                'vehicle:id,code,name,occupant_capacity',
                'driver:id,dni,names,last_names,employee_type_id',
                'driver.employeeType:id,name',
                'helpers:id,dni,names,last_names,employee_type_id',
                'helpers.employeeType:id,name',
            ])
            ->whereDate('schedule_date', '>=', $startDate)
            ->whereDate('schedule_date', '<=', $endDate)
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->when($zoneIds !== [], fn ($q) => $q->whereIn('zone_id', $zoneIds))
            ->get();

        $originShifts = $baseSchedules
            ->pluck('shift')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn (Shift $shift) => [
                'id' => $shift->id,
                'name' => $shift->name,
                'start_time' => $shift->start_time,
                'end_time' => $shift->end_time,
            ])
            ->all();

        $effectiveShiftId = $shiftId > 0
            ? $shiftId
            : (count($originShifts) === 1 ? (int) $originShifts[0]['id'] : 0);

        $schedules = $effectiveShiftId > 0
            ? $baseSchedules->where('shift_id', $effectiveShiftId)->values()
            : $baseSchedules;

        $originDrivers = $schedules
            ->pluck('driver')
            ->filter()
            ->unique('id')
            ->sortBy('last_names')
            ->values()
            ->map(fn (Employee $emp) => [
                'id' => $emp->id,
                'dni' => $emp->dni,
                'names' => $emp->names,
                'last_names' => $emp->last_names,
                'role' => $emp->employeeType?->name ?? 'Conductor',
            ])
            ->all();

        $originOccupants = $schedules
            ->flatMap(fn (Schedule $schedule) => $schedule->helpers)
            ->filter()
            ->unique('id')
            ->sortBy('last_names')
            ->values()
            ->map(fn (Employee $emp) => [
                'id' => $emp->id,
                'dni' => $emp->dni,
                'names' => $emp->names,
                'last_names' => $emp->last_names,
                'role' => $emp->employeeType?->name ?? 'Ayudante',
            ])
            ->all();

        $originVehicles = $schedules
            ->pluck('vehicle')
            ->filter()
            ->unique('id')
            ->sortBy('code')
            ->values()
            ->map(fn (Vehicle $vehicle) => [
                'id' => $vehicle->id,
                'code' => $vehicle->code,
                'name' => $vehicle->name,
                'occupant_capacity' => (int) $vehicle->occupant_capacity,
            ])
            ->all();

        $effectiveShift = $effectiveShiftId > 0 ? Shift::find($effectiveShiftId) : null;
        $attendedEmployeeIds = Attendance::query()
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->where('status', 'Presente')
            ->get(['employee_id', 'shift'])
            ->filter(function (Attendance $attendance) use ($effectiveShift) {
                if (! $effectiveShift) {
                    return true;
                }
                if (empty($attendance->shift)) {
                    return true;
                }

                $attShift = mb_strtolower(trim((string) $attendance->shift));
                $shiftName = mb_strtolower(trim($effectiveShift->name));

                return $attShift === $shiftName || str_starts_with($attShift, $shiftName.' (');
            })
            ->pluck('employee_id')
            ->unique()
            ->values()
            ->all();

        $attendedEmployees = $attendedEmployeeIds === []
            ? []
            : Employee::query()
                ->with('employeeType:id,name')
                ->where('status', 'Activo')
                ->whereIn('id', $attendedEmployeeIds)
                ->orderBy('last_names')
                ->orderBy('names')
                ->get(['id', 'dni', 'names', 'last_names', 'employee_type_id'])
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'dni' => $employee->dni,
                    'names' => $employee->names,
                    'last_names' => $employee->last_names,
                    'role' => $employee->employeeType?->name ?? 'Personal',
                    'is_driver' => mb_strtolower($employee->employeeType?->name ?? '') === 'conductor',
                ])
                ->values()
                ->all();

        return [
            'effective_shift_id' => $effectiveShiftId ?: null,
            'matched_schedules_count' => $schedules->count(),
            'origin_shifts' => $originShifts,
            'origin_drivers' => $originDrivers,
            'origin_occupants' => $originOccupants,
            'origin_vehicles' => $originVehicles,
            'attended_employees' => $attendedEmployees,
        ];
    }

    private function validateBulkPayload(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer', 'exists:zones,id'],
            'change_type' => ['required', Rule::in([
                ScheduleChangeRecord::TYPE_SHIFT,
                ScheduleChangeRecord::TYPE_DRIVER,
                ScheduleChangeRecord::TYPE_OCCUPANT,
                ScheduleChangeRecord::TYPE_VEHICLE,
            ])],
            'change_reason_id' => ['required', 'exists:change_reasons,id'],
            'reason_detail' => ['nullable', 'string', 'max:500'],
            'full_description' => ['required', 'string', 'max:1000'],
            'replace_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'new_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'replace_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'new_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'replace_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'new_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ], [
            'start_date.required' => 'Ingrese la fecha de inicio.',
            'end_date.required' => 'Ingrese la fecha de fin.',
            'change_type.required' => 'Seleccione el tipo de cambio.',
            'change_reason_id.required' => 'Seleccione el motivo predefinido.',
            'full_description.required' => 'La descripción completa del cambio es obligatoria.',
        ], [
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'change_type' => 'tipo de cambio',
            'change_reason_id' => 'motivo predefinido',
            'full_description' => 'descripción completa del cambio',
        ]);

        $type = $validated['change_type'];
        if ($type === ScheduleChangeRecord::TYPE_SHIFT) {
            if (empty($validated['replace_shift_id']) || empty($validated['new_shift_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'replace_shift_id' => ['Seleccione el turno a reemplazar y el nuevo turno.'],
                ]);
            }
            if ((int) $validated['replace_shift_id'] === (int) $validated['new_shift_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'new_shift_id' => ['El nuevo turno debe ser distinto al turno actual.'],
                ]);
            }
        }
        if (in_array($type, [ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT], true)) {
            if (empty($validated['replace_employee_id']) || empty($validated['new_employee_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'replace_employee_id' => ['Seleccione el personal a reemplazar y el nuevo personal.'],
                ]);
            }
            if ((int) $validated['replace_employee_id'] === (int) $validated['new_employee_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'new_employee_id' => ['El personal reemplazante debe ser distinto al actual.'],
                ]);
            }
        }
        if ($type === ScheduleChangeRecord::TYPE_VEHICLE) {
            if (empty($validated['replace_vehicle_id']) || empty($validated['new_vehicle_id'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'replace_vehicle_id' => ['Seleccione el vehículo a reemplazar y el nuevo vehículo.'],
                ]);
            }
            if ((int) $validated['replace_vehicle_id'] === (int) $validated['new_vehicle_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'new_vehicle_id' => ['El nuevo vehículo debe ser distinto al vehículo actual.'],
                ]);
            }
        }

        $validated['zone_ids'] = collect($validated['zone_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        return $validated;
    }

    private function buildPreviewSummary(array $payload): array
    {
        $zones = empty($payload['zone_ids'])
            ? 'Todas las zonas'
            : Zone::whereIn('id', $payload['zone_ids'])->pluck('name')->join(', ');

        return [
            'change_type' => $payload['change_type'],
            'period_start' => $payload['start_date'],
            'period_end' => $payload['end_date'],
            'zones' => $zones,
            'full_description' => $payload['full_description'],
        ];
    }
}
