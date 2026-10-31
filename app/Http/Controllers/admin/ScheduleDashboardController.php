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

        $schedule->update([
            'shift_id' => $validated['shift_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'driver_employee_id' => $validated['driver_employee_id'],
        ]);
        $schedule->helpers()->sync($helperIds);

        return response()->json([
            'message' => 'Programación actualizada correctamente.',
        ]);
    }
}
