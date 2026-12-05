<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Services\ScheduleDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
class ScheduleDashboardController extends Controller
{
    public function __construct(private ScheduleDashboardService $dashboardService) {}

    public function index(Request $request)
    {
        $date = Carbon::parse($request->input('date', now()->toDateString()));
        $shiftId = $request->input('shift_id');
        $shiftId = $shiftId && $shiftId !== 'all' ? (int) $shiftId : null;

        $payload = $this->dashboardService->build($date, $shiftId);

        if ($request->ajax()) {
            return response()->json($payload);
        }

        return view('admin.schedules.dashboard', [
            'shifts' => Shift::orderBy('name')->get(['id', 'name']),
            'date' => $date->format('Y-m-d'),
            'shiftId' => $shiftId,
            'initial' => $payload,
        ]);
    }

    public function editor(Schedule $schedule)
    {
        $schedule->load(['shift', 'vehicle', 'driver.employeeType', 'helpers.employeeType', 'zone', 'staffGroup']);

        return view('admin.schedules.editor', [
            'schedule' => $schedule,
            'shifts' => Shift::orderBy('name')->get(['id', 'name', 'start_time', 'end_time']),
            'vehicles' => Vehicle::orderBy('code')->get(['id', 'code', 'name']),
            'employees' => Employee::query()->where('status', 'Activo')->orderBy('last_names')->get(['id', 'names', 'last_names', 'employee_type_id']),
        ]);
    }

    public function updateEditor(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'exists:shifts,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_employee_id' => ['required', 'exists:employees,id'],
            'helper_ids' => ['nullable', 'array'],
            'helper_ids.*' => ['integer', 'distinct', 'exists:employees,id'],
            'replacement_map' => ['nullable', 'array'],
        ], [], [
            'shift_id' => 'turno',
            'vehicle_id' => 'vehículo',
            'driver_employee_id' => 'conductor',
            'helper_ids' => 'ayudantes',
        ]);

        $helperIds = collect($request->input('helper_ids', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $driverId = (int) $validated['driver_employee_id'];
        $targetShiftId = (int) $validated['shift_id'];
        $targetVehicleId = (int) $validated['vehicle_id'];

        if (in_array($driverId, $helperIds, true)) {
            throw ValidationException::withMessages([
                'helper_ids' => ['El conductor no puede repetirse como ayudante en la misma programación.'],
            ]);
        }

        $overlappingShiftIds = Shift::overlappingIds($targetShiftId);
        $dateLabel = $schedule->schedule_date?->format('d/m/Y') ?? (string) $schedule->schedule_date;

        foreach (array_values(array_unique(array_merge([$driverId], $helperIds))) as $employeeId) {
            $conflict = Schedule::query()
                ->whereKeyNot($schedule->id)
                ->whereDate('schedule_date', $schedule->schedule_date)
                ->whereIn('status', Schedule::ACTIVE_STATUSES)
                ->whereIn('shift_id', $overlappingShiftIds)
                ->where(function ($query) use ($employeeId) {
                    $query->where('driver_employee_id', $employeeId)
                        ->orWhereHas('helpers', fn ($helperQuery) => $helperQuery->where('employees.id', $employeeId));
                })
                ->exists();

            if ($conflict) {
                $emp = Employee::find($employeeId);
                $empName = $emp ? trim($emp->names.' '.$emp->last_names) : 'El trabajador seleccionado';
                throw ValidationException::withMessages([
                    'driver_employee_id' => ["Cruce de horario el {$dateLabel}: {$empName} ya tiene otra programación activa en ese turno u horario."],
                ]);
            }
        }

        $vehicleConflict = Schedule::query()
            ->whereKeyNot($schedule->id)
            ->whereDate('schedule_date', $schedule->schedule_date)
            ->whereIn('status', Schedule::ACTIVE_STATUSES)
            ->whereIn('shift_id', $overlappingShiftIds)
            ->where('vehicle_id', $targetVehicleId)
            ->exists();

        if ($vehicleConflict) {
            $veh = Vehicle::find($targetVehicleId);
            $vehLabel = $veh ? trim($veh->code.' - '.$veh->name) : 'El vehículo seleccionado';
            throw ValidationException::withMessages([
                'vehicle_id' => ["Cruce de horario el {$dateLabel}: {$vehLabel} ya tiene otra programación activa en ese turno u horario."],
            ]);
        }

        $schedule->update([
            'shift_id' => $targetShiftId,
            'vehicle_id' => $targetVehicleId,
            'driver_employee_id' => $driverId,
        ]);
        $schedule->helpers()->sync($helperIds);

        return response()->json([
            'message' => 'Programación actualizada correctamente.',
        ]);
    }
}
