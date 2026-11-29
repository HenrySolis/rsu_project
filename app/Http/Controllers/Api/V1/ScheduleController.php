<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'in:Programado,Finalizado,Cancelado'],
        ]);

        $schedules = $this->assignedSchedules($request->user())
            ->when(
                empty($validated['start_date']) && empty($validated['end_date']),
                fn ($query) => $query->whereDate('schedule_date', '>=', today())
            )
            ->when(isset($validated['start_date']), fn ($query) => $query->whereDate('schedule_date', '>=', $validated['start_date']))
            ->when(isset($validated['end_date']), fn ($query) => $query->whereDate('schedule_date', '<=', $validated['end_date']))
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->orderBy('schedule_date')
            ->orderBy('shift_id')
            ->paginate(20);

        return response()->json([
            'data' => $schedules->getCollection()->map(fn (Schedule $schedule) => $this->schedulePayload($schedule)),
            'meta' => [
                'current_page' => $schedules->currentPage(),
                'last_page' => $schedules->lastPage(),
                'per_page' => $schedules->perPage(),
                'total' => $schedules->total(),
            ],
        ]);
    }

    public function today(Request $request): JsonResponse
    {
        $schedules = $this->assignedSchedules($request->user())
            ->whereDate('schedule_date', today())
            ->orderBy('shift_id')
            ->get();

        return response()->json([
            'date' => today()->toDateString(),
            'data' => $schedules->map(fn (Schedule $schedule) => $this->schedulePayload($schedule)),
        ]);
    }

    public function show(Request $request, int $schedule): JsonResponse
    {
        $schedule = $this->assignedSchedules($request->user())->findOrFail($schedule);

        return response()->json(['data' => $this->schedulePayload($schedule)]);
    }

    public function recordAttendance(Request $request, int $schedule): JsonResponse
    {
        $validated = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.employee_id' => ['required', 'integer', 'distinct'],
            'attendance.*.status' => ['required', 'in:Presente,Ausente'],
            'attendance.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (collect($validated['attendance'])->contains(fn (array $item) => $item['status'] !== 'Presente')) {
            throw ValidationException::withMessages([
                'attendance' => ['Solo se puede guardar la asistencia si todos los integrantes están presentes.'],
            ]);
        }

        $records = DB::transaction(function () use ($request, $schedule, $validated) {
            $schedule = $this->assignedSchedules($request->user())
                ->whereKey($schedule)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureScheduleIsToday($schedule);

            if ($schedule->attendances()->whereNotNull('schedule_id')->exists()) {
                abort(409, 'La asistencia de esta programación ya fue registrada.');
            }

            $schedule->load('helpers:id,names,last_names');
            $crewIds = collect([$schedule->driver_employee_id])
                ->merge($schedule->helpers->modelKeys())
                ->unique()
                ->sort()
                ->values();
            $submittedIds = collect($validated['attendance'])
                ->pluck('employee_id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values();

            if ($crewIds->all() !== $submittedIds->all()) {
                throw ValidationException::withMessages([
                    'attendance' => ['Debe registrar una asistencia para cada integrante asignado y solo para ellos.'],
                ]);
            }

            $employees = Employee::whereIn('id', $crewIds)->get()->keyBy('id');
            $now = now();

            return collect($validated['attendance'])->map(function (array $item) use ($schedule, $employees, $now) {
                $employee = $employees->get((int) $item['employee_id']);
                $notes = $item['notes'] ?? 'Registro desde la aplicación del conductor.';

                return Attendance::create([
                    'employee_id' => $employee->id,
                    'schedule_id' => $schedule->id,
                    'date' => $schedule->schedule_date,
                    'time' => $now->format('H:i:s'),
                    'shift' => $schedule->shift->name,
                    'type' => 'Entrada',
                    'status' => $item['status'],
                    'notes' => $notes,
                ])->load('employee:id,names,last_names,dni');
            });
        });

        return response()->json([
            'message' => 'Asistencia de la cuadrilla registrada correctamente.',
            'data' => $records->map(fn (Attendance $attendance) => [
                'employee_id' => $attendance->employee_id,
                'employee_name' => trim($attendance->employee->names.' '.$attendance->employee->last_names),
                'status' => $attendance->status,
                'time' => $attendance->time,
            ]),
        ], 201);
    }

    private function assignedSchedules(Employee $employee)
    {
        return Schedule::query()
            ->with([
                'shift:id,name,start_time,end_time',
                'zone:id,name,department,province,district,coordinates',
                'vehicle:id,code,name',
                'driver:id,names,last_names,license',
                'helpers:id,names,last_names',
                'attendances:id,schedule_id,employee_id,status,time',
                'trip:id,schedule_id,status,started_at,finished_at',
            ])
            ->where('driver_employee_id', $employee->id);
    }

    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'date' => $schedule->schedule_date->toDateString(),
            'status' => $schedule->status,
            'observations' => $schedule->observations,
            'shift' => [
                'id' => $schedule->shift->id,
                'name' => $schedule->shift->name,
                'starts_at' => $schedule->shift->start_time,
                'ends_at' => $schedule->shift->end_time,
            ],
            'service_zone' => [
                'id' => $schedule->zone->id,
                'name' => $schedule->zone->name,
                'department' => $schedule->zone->department,
                'province' => $schedule->zone->province,
                'district' => $schedule->zone->district,
                'coordinates' => $schedule->zone->coordinates,
            ],
            'vehicle' => [
                'id' => $schedule->vehicle->id,
                'code' => $schedule->vehicle->code,
                'name' => $schedule->vehicle->name,
            ],
            'driver' => [
                'id' => $schedule->driver->id,
                'name' => trim($schedule->driver->names.' '.$schedule->driver->last_names),
                'license' => $schedule->driver->license,
            ],
            'crew' => $schedule->helpers->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => trim($employee->names.' '.$employee->last_names),
            ])->values(),
            'attendance' => $schedule->attendances->map(fn (Attendance $attendance) => [
                'employee_id' => $attendance->employee_id,
                'status' => $attendance->status,
                'time' => $attendance->time,
            ])->values(),
            'trip' => $schedule->trip ? [
                'id' => $schedule->trip->id,
                'status' => $schedule->trip->status,
                'started_at' => $schedule->trip->started_at,
                'finished_at' => $schedule->trip->finished_at,
            ] : null,
        ];
    }

    private function ensureScheduleIsToday(Schedule $schedule): void
    {
        abort_unless($schedule->status === Schedule::STATUS_PROGRAMADO, 422, 'La programación no está disponible para operación.');
        abort_unless($schedule->schedule_date->isToday(), 422, 'Solo se puede operar una programación del día de hoy.');
    }
}
