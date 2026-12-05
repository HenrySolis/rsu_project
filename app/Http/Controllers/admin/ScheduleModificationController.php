<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleChangeLog;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Services\ScheduleAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modificar programación de un día específico (Avance 05):
 * cambio de turno, vehículo o personal, con motivo obligatorio y estado "Reprogramado".
 */
class ScheduleModificationController extends Controller
{
    public function __construct(private ScheduleAvailabilityService $availability) {}

    public function edit(Schedule $schedule)
    {
        $this->ensureEditable($schedule);

        $schedule->load(['shift', 'zone', 'vehicle', 'driver.employeeType', 'helpers.employeeType', 'staffGroup']);

        return view('admin.schedules.modify', [
            'schedule' => $schedule,
            'shifts' => Shift::orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']),
            'vehicles' => Vehicle::orderBy('code')->get(['id', 'code', 'name', 'occupant_capacity']),
            'reasons' => ChangeReason::orderBy('name')->get(['id', 'name']),
            'bootstrap' => [
                'driver' => $this->employeeCard($schedule->driver),
                'helpers' => $schedule->helpers->map(fn (Employee $employee) => $this->employeeCard($employee))->values()->all(),
                'searchUrl' => route('admin.staff-groups.employees.search'),
            ],
        ]);
    }

    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        $this->ensureEditable($schedule);

        $request->merge([
            'helper_ids' => collect($request->input('helper_ids', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all(),
        ]);

        $validated = $request->validate([
            'shift_id' => ['required', 'integer', 'exists:shifts,id'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'driver_employee_id' => ['required', 'integer', 'exists:employees,id'],
            'helper_ids' => ['nullable', 'array'],
            'helper_ids.*' => ['integer', 'distinct', 'exists:employees,id'],
            'change_reason_id' => ['required', 'integer', 'exists:change_reasons,id'],
            'reason_detail' => ['nullable', 'string', 'max:500'],
        ], [
            'change_reason_id.required' => 'Seleccione el motivo del cambio.',
            'change_reason_id.exists' => 'El motivo seleccionado no es válido.',
            'driver_employee_id.required' => 'Seleccione el conductor.',
            'helper_ids.*.distinct' => 'No repita ayudantes en la programación.',
            'reason_detail.max' => 'El detalle del motivo no puede superar los 500 caracteres.',
        ], [
            'shift_id' => 'turno',
            'vehicle_id' => 'vehículo',
            'driver_employee_id' => 'conductor',
            'helper_ids' => 'ayudantes',
            'change_reason_id' => 'motivo',
            'reason_detail' => 'detalle del motivo',
        ]);

        $helperIds = $validated['helper_ids'] ?? [];
        $driverId = (int) $validated['driver_employee_id'];
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        if (in_array($driverId, $helperIds, true)) {
            throw ValidationException::withMessages(['helper_ids' => ['El conductor no puede repetirse como ayudante.']]);
        }
        $maxHelpers = max(0, (int) $vehicle->occupant_capacity - 1);
        if (count($helperIds) > $maxHelpers) {
            throw ValidationException::withMessages(['helper_ids' => ['El vehículo admite como máximo '.$maxHelpers.' ayudante(s).']]);
        }
        if ($maxHelpers > 0 && $helperIds === []) {
            throw ValidationException::withMessages(['helper_ids' => ['Registre al menos un ayudante.']]);
        }

        $schedule->load(['shift', 'vehicle', 'driver', 'helpers']);
        $currentHelperIds = $schedule->helpers->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $newHelperIds = collect($helperIds)->map(fn ($id) => (int) $id)->sort()->values()->all();

        $shiftChanged = (int) $validated['shift_id'] !== (int) $schedule->shift_id;
        $vehicleChanged = (int) $validated['vehicle_id'] !== (int) $schedule->vehicle_id;
        $driverChanged = $driverId !== (int) $schedule->driver_employee_id;
        $helpersChanged = $currentHelperIds !== $newHelperIds;

        if (! ($shiftChanged || $vehicleChanged || $driverChanged || $helpersChanged)) {
            return response()->json(['message' => 'No se detectaron cambios en la programación.'], 422);
        }

        // Solo se valida disponibilidad de vacaciones/contrato del personal que realmente cambia.
        $addedHelperIds = array_values(array_diff($newHelperIds, $currentHelperIds));
        $checkEmployees = array_values(array_filter(array_merge($driverChanged ? [$driverId] : [], $addedHelperIds)));
        $targetShiftId = (int) $validated['shift_id'];

        if ($checkEmployees !== []) {
            $result = $this->availability->validate([
                'start_date' => $schedule->schedule_date->toDateString(),
                'end_date' => $schedule->schedule_date->toDateString(),
                'weekdays' => [$schedule->schedule_date->isoWeekday()],
                'shift_id' => $targetShiftId,
                'driver_employee_id' => $driverChanged ? $driverId : 0,
                'helper_ids' => $addedHelperIds,
                'exclude_schedule_ids' => [$schedule->id],
            ]);

            $blocking = collect($result['errors'] ?? [])->reject(fn (array $error) => $error['type'] === 'general')->values()->all();
            if ($blocking !== []) {
                return response()->json([
                    'message' => 'Debe corregir las inconsistencias antes de guardar.',
                    'availability' => [
                        'ok' => false,
                        'errors' => $blocking,
                        'suggestions' => $result['suggestions'] ?? [],
                    ],
                ], 422);
            }
        }

        // Req. 05: Validar cruces de horario o doble asignación en la misma fecha y turno (o turnos superpuestos) para todo el personal resultante.
        $overlappingShiftIds = Shift::overlappingIds($targetShiftId);
        foreach (array_values(array_unique(array_merge([$driverId], $newHelperIds))) as $employeeId) {
            $hasStaffConflict = Schedule::query()
                ->whereKeyNot($schedule->id)
                ->whereDate('schedule_date', $schedule->schedule_date)
                ->whereIn('status', Schedule::ACTIVE_STATUSES)
                ->whereIn('shift_id', $overlappingShiftIds)
                ->where(function ($query) use ($employeeId) {
                    $query->where('driver_employee_id', $employeeId)
                        ->orWhereHas('helpers', fn ($helperQuery) => $helperQuery->where('employees.id', $employeeId));
                })
                ->exists();

            if ($hasStaffConflict) {
                $empName = $this->employeeName(Employee::find($employeeId));

                return response()->json([
                    'message' => "{$empName} ya tiene otra programación activa en ese turno o en un horario que se cruza el ".$schedule->schedule_date->format('d/m/Y').'.',
                ], 422);
            }
        }

        if (($shiftChanged || $vehicleChanged) && $this->vehicleIsBusy($schedule, (int) $validated['vehicle_id'], $targetShiftId)) {
            return response()->json([
                'message' => 'El vehículo seleccionado ya está programado en ese turno o en un horario que se cruza el '.$schedule->schedule_date->format('d/m/Y').'.',
            ], 422);
        }

        $newShift = Shift::find($validated['shift_id']);
        $changes = [];
        if ($shiftChanged) {
            $changes[] = 'Turno: '.$schedule->shift?->name.' → '.$newShift?->name;
        }
        if ($vehicleChanged) {
            $changes[] = 'Vehículo: '.$this->vehicleLabel($schedule->vehicle).' → '.$this->vehicleLabel($vehicle);
        }
        if ($driverChanged) {
            $changes[] = 'Conductor: '.$this->employeeName($schedule->driver).' → '.$this->employeeName(Employee::find($driverId));
        }
        if ($helpersChanged) {
            $changes[] = 'Ayudantes: '.$this->employeeNames($schedule->helpers).' → '.$this->employeeNames(Employee::whereIn('id', $newHelperIds)->get());
        }

        $before = [
            'shift_id' => $schedule->shift_id,
            'vehicle_id' => $schedule->vehicle_id,
            'driver_employee_id' => $schedule->driver_employee_id,
            'helper_ids' => $currentHelperIds,
            'status' => $schedule->status,
        ];

        DB::transaction(function () use ($schedule, $validated, $driverId, $newHelperIds, $changes, $before, $request) {
            $schedule->update([
                'shift_id' => $validated['shift_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'driver_employee_id' => $driverId,
                'status' => Schedule::STATUS_REPROGRAMADO,
            ]);
            $schedule->helpers()->sync($newHelperIds);

            ScheduleChangeLog::create([
                'schedule_id' => $schedule->id,
                'user_id' => $request->user()?->id,
                'action' => 'rescheduled',
                'change_reason_id' => $validated['change_reason_id'],
                'reason_detail' => $validated['reason_detail'] ?? null,
                'description' => implode(' | ', $changes),
                'snapshot' => [
                    'before' => $before,
                    'after' => [
                        'shift_id' => (int) $validated['shift_id'],
                        'vehicle_id' => (int) $validated['vehicle_id'],
                        'driver_employee_id' => $driverId,
                        'helper_ids' => $newHelperIds,
                        'status' => Schedule::STATUS_REPROGRAMADO,
                    ],
                    'schedule_date' => $schedule->schedule_date->toDateString(),
                ],
            ]);
        });

        return response()->json([
            'message' => 'Programación modificada correctamente. Estado: Reprogramado.',
            'status' => Schedule::STATUS_REPROGRAMADO,
        ]);
    }

    private function ensureEditable(Schedule $schedule): void
    {
        abort_unless(
            in_array($schedule->status, Schedule::OPERABLE_STATUSES, true),
            403,
            'Solo se pueden modificar programaciones en estado Programado o Reprogramado.'
        );
        abort_if($schedule->trip()->exists(), 403, 'La programación no puede modificarse porque ya tiene un recorrido registrado.');
    }

    private function vehicleIsBusy(Schedule $schedule, int $vehicleId, int $shiftId): bool
    {
        return Schedule::query()
            ->whereKeyNot($schedule->id)
            ->whereDate('schedule_date', $schedule->schedule_date)
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->where('vehicle_id', $vehicleId)
            ->whereIn('shift_id', Shift::overlappingIds($shiftId))
            ->exists();
    }

    private function vehicleLabel(?Vehicle $vehicle): string
    {
        return $vehicle ? trim(($vehicle->code ?? '').' - '.($vehicle->name ?? ''), ' -') : '—';
    }

    private function employeeName(?Employee $employee): string
    {
        return $employee ? trim($employee->names.' '.$employee->last_names) : '—';
    }

    private function employeeNames($employees): string
    {
        $names = collect($employees)->map(fn (Employee $employee) => $this->employeeName($employee))->implode(', ');

        return $names !== '' ? $names : '—';
    }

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
