<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MaintenanceScheduleController extends Controller
{
    public function index(Request $request, Maintenance $maintenance)
    {
        $schedules = $maintenance->schedules()
            ->with(['vehicle', 'employee'])
            ->withCount('days')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        if ($request->ajax()) {
            return response()->json([
                'data' => $schedules->map(function ($s) {
                    $vehicleLabel = trim(($s->vehicle->code ?? '') . ' - ' . ($s->vehicle->plate ?? $s->vehicle->name ?? 'Vehículo #' . $s->vehicle_id), ' -');
                    $employeeName = trim(($s->employee->names ?? '') . ' ' . ($s->employee->last_names ?? ''));

                    return [
                        'id'               => $s->id,
                        'day_of_week'      => $s->day_of_week,
                        'day_name'         => $s->day_name,
                        'vehicle_id'       => $s->vehicle_id,
                        'vehicle_name'     => $vehicleLabel,
                        'employee_id'      => $s->employee_id,
                        'employee_name'    => $employeeName ?: 'Empleado #' . $s->employee_id,
                        'maintenance_type' => $s->maintenance_type,
                        'type_label'       => $s->type_label,
                        'start_time'       => Carbon::parse($s->start_time)->format('H:i'),
                        'start_time_fmt'   => Carbon::parse($s->start_time)->format('h:i a'),
                        'end_time'         => Carbon::parse($s->end_time)->format('H:i'),
                        'end_time_fmt'     => Carbon::parse($s->end_time)->format('h:i a'),
                        'days_count'       => $s->days_count,
                        'days_url'         => route('admin.maintenance-schedules.days.index', $s->id),
                    ];
                }),
            ]);
        }

        $vehicles  = Vehicle::orderBy('id')->get();
        $employees = Employee::orderBy('id')->get();

        return view('admin.maintenances.schedules', compact('maintenance', 'schedules', 'vehicles', 'employees'));
    }

    public function store(Request $request, Maintenance $maintenance)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_id'       => 'required|exists:vehicles,id',
            'employee_id'      => 'required|exists:employees,id',
            'maintenance_type' => 'required|in:PREVENTIVO,LIMPIEZA,REPARACION',
            'day_of_week'      => 'required|integer|between:1,7',
            'start_time'       => 'required|date_format:H:i',
            'end_time'         => 'required|date_format:H:i|after:start_time',
        ], [
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // 1. Validar cruce de vehículo
        if ($this->hasVehicleOverlap($maintenance, (int) $request->vehicle_id, (int) $request->day_of_week, $request->start_time, $request->end_time)) {
            return response()->json([
                'message' => 'El vehículo seleccionado ya tiene un mantenimiento programado ese día en un horario que se cruza.',
            ], 422);
        }

        // 2. Validar cruce de responsable
        if ($this->hasEmployeeOverlap($maintenance, (int) $request->employee_id, (int) $request->day_of_week, $request->start_time, $request->end_time)) {
            return response()->json([
                'message' => 'El responsable seleccionado ya tiene asignado otro mantenimiento ese mismo día y horario.',
            ], 422);
        }

        $generatedCount = 0;

        DB::transaction(function () use ($maintenance, $validator, &$generatedCount) {
            $schedule = $maintenance->schedules()->create($validator->validated());
            $generatedCount = $this->generateScheduleDays($maintenance, $schedule);
        });

        return response()->json([
            'message' => "Horario registrado y se generaron {$generatedCount} días de mantenimiento automáticamente.",
        ]);
    }

    public function update(Request $request, Maintenance $maintenance, MaintenanceSchedule $schedule)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_id'       => 'required|exists:vehicles,id',
            'employee_id'      => 'required|exists:employees,id',
            'maintenance_type' => 'required|in:PREVENTIVO,LIMPIEZA,REPARACION',
            'day_of_week'      => 'required|integer|between:1,7',
            'start_time'       => 'required|date_format:H:i',
            'end_time'         => 'required|date_format:H:i|after:start_time',
        ], [
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($this->hasVehicleOverlap($maintenance, (int) $request->vehicle_id, (int) $request->day_of_week, $request->start_time, $request->end_time, $schedule->id)) {
            return response()->json([
                'message' => 'El vehículo seleccionado ya tiene otro mantenimiento programado ese día en un horario que se cruza.',
            ], 422);
        }

        if ($this->hasEmployeeOverlap($maintenance, (int) $request->employee_id, (int) $request->day_of_week, $request->start_time, $request->end_time, $schedule->id)) {
            return response()->json([
                'message' => 'El responsable seleccionado ya tiene asignado otro mantenimiento ese mismo día y horario.',
            ], 422);
        }

        DB::transaction(function () use ($maintenance, $schedule, $validator) {
            $oldDayOfWeek = (int) $schedule->day_of_week;
            $schedule->update($validator->validated());

            // Si cambió el día de la semana, regenerar los días correspondientes
            if ($oldDayOfWeek !== (int) $schedule->day_of_week) {
                $schedule->days()->delete();
                $this->generateScheduleDays($maintenance, $schedule);
            }
        });

        return response()->json([
            'message' => 'Horario actualizado correctamente.',
        ]);
    }

    public function destroy(Maintenance $maintenance, MaintenanceSchedule $schedule)
    {
        // Gracias a onDelete('cascade') en la migración, también elimina sus días generados
        $schedule->delete();

        return response()->json([
            'message' => 'Horario y sus días programados eliminados correctamente.',
        ]);
    }

    private function generateScheduleDays(Maintenance $maintenance, MaintenanceSchedule $schedule): int
    {
        $period = CarbonPeriod::create($maintenance->start_date, $maintenance->end_date);
        $records = [];
        $now = now();

        foreach ($period as $date) {
            if ($date->dayOfWeekIso === (int) $schedule->day_of_week) {
                $records[] = [
                    'maintenance_schedule_id' => $schedule->id,
                    'scheduled_date'          => $date->format('Y-m-d'),
                    'observation'             => 'Pendiente',
                    'status'                  => 'PENDIENTE',
                    'created_at'              => $now,
                    'updated_at'              => $now,
                ];
            }
        }

        if (!empty($records)) {
            $schedule->days()->insert($records);
        }

        return count($records);
    }

    private function hasVehicleOverlap(Maintenance $maintenance, int $vehicleId, int $dayOfWeek, string $startTime, string $endTime, ?int $ignoreId = null): bool
    {
        return MaintenanceSchedule::where('vehicle_id', $vehicleId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->whereHas('maintenance', function ($q) use ($maintenance) {
                $q->where('start_date', '<=', $maintenance->end_date)
                  ->where('end_date', '>=', $maintenance->start_date);
            })
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }

    private function hasEmployeeOverlap(Maintenance $maintenance, int $employeeId, int $dayOfWeek, string $startTime, string $endTime, ?int $ignoreId = null): bool
    {
        return MaintenanceSchedule::where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->whereHas('maintenance', function ($q) use ($maintenance) {
                $q->where('start_date', '<=', $maintenance->end_date)
                  ->where('end_date', '>=', $maintenance->start_date);
            })
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }
}