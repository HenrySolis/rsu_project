<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\Shift;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = \App\Models\Attendance::with('employee');

            // 1. Capturar fechas o usar el día actual por defecto
            $startDate = $request->start_date ?? \Carbon\Carbon::now('America/Lima')->format('Y-m-d');
            $endDate = $request->end_date ?? \Carbon\Carbon::now('America/Lima')->format('Y-m-d');

            if ($startDate && $endDate) {
                $query->whereBetween('date', [$startDate, $endDate]);
            }

            // 2. Filtro de búsqueda por empleado (DNI, Nombre o Apellido)
            if ($request->filled('employee_search')) {
                $search = $request->employee_search;
                $query->whereHas('employee', function ($q) use ($search) {
                    $q->where('dni', 'like', "%{$search}%")
                      ->orWhere('names', 'like', "%{$search}%")
                      ->orWhere('last_names', 'like', "%{$search}%");
                });
            }

            // 3. Req. 04: Agrupado alfabéticamente por empleado, orden cronológico ascendente, Entrada antes que Salida
            $attendances = $query->get()
                ->sort(function (Attendance $a, Attendance $b) {
                    $nameA = mb_strtolower(trim(($a->employee->names ?? '') . ' ' . ($a->employee->last_names ?? '')));
                    $nameB = mb_strtolower(trim(($b->employee->names ?? '') . ' ' . ($b->employee->last_names ?? '')));
                    $dateA = $a->date instanceof CarbonInterface ? $a->date->format('Y-m-d') : (string) $a->date;
                    $dateB = $b->date instanceof CarbonInterface ? $b->date->format('Y-m-d') : (string) $b->date;
                    $timeA = Carbon::parse($a->time)->format('H:i:s');
                    $timeB = Carbon::parse($b->time)->format('H:i:s');
                    $typeA = $a->type === 'Entrada' ? 0 : 1;
                    $typeB = $b->type === 'Entrada' ? 0 : 1;

                    return [$nameA, $dateA, $timeA, $typeA, $a->id] <=> [$nameB, $dateB, $timeB, $typeB, $b->id];
                })
                ->values()
                ->map(function ($attendance) {
                    return [
                        'id' => $attendance->id,
                        'dni' => $attendance->employee->dni,
                        'employee_name' => $attendance->employee->names . ' ' . $attendance->employee->last_names,
                        'date' => \Carbon\Carbon::parse($attendance->date)->format('d/m/Y'),
                        'time' => \Carbon\Carbon::parse($attendance->time)->format('h:i A'),
                        'shift' => $attendance->shift,
                        'type' => $attendance->type,
                        'status' => $attendance->status,
                    ];
                });

            return response()->json(['data' => $attendances]);
        }

        return view('admin.attendances.index');
    }

    public function create()
    {
        $employees = Employee::where('status', 'Activo')
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(function ($emp) {
                return [$emp->id => $emp->names . ' ' . $emp->last_names . ' - ' . $emp->dni];
            });

        $now = Carbon::now('America/Lima');
        $today = $now->toDateString();
        $shifts = $this->orderedShifts();
        $shiftOptions = $this->buildShiftOptions($shifts);
        $matchedShift = $this->resolveShiftForTime($now, $shifts);
        $defaultShift = $matchedShift ? $this->formatShiftLabel($matchedShift) : null;

        $lastMarksToday = Attendance::query()
            ->where('date', $today)
            ->orderBy('time', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->unique('employee_id')
            ->mapWithKeys(function (Attendance $attendance) {
                $nextType = $attendance->type === 'Entrada' ? 'Salida' : 'Entrada';

                return [$attendance->employee_id => $nextType];
            });

        return view('admin.attendances.create', compact('employees', 'shiftOptions', 'defaultShift', 'lastMarksToday', 'today'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'time' => 'required',
            'shift' => 'nullable|string|max:50',
            'status' => 'required|in:Presente,Ausente',
            'notes' => 'nullable|string',
        ]);

        $attendanceDate = Carbon::parse($validated['date'], 'America/Lima')->startOfDay();

        // Req. 22: Bloquear marcaciones los domingos (permitir sábados)
        if ($weekendMessage = $this->weekendBlockMessage($attendanceDate)) {
            return $this->validationErrorResponse($request, 'date', $weekendMessage);
        }

        // Req. 02 y 23: Exigir contrato activo vigente en la fecha de asistencia
        if (! $this->hasActiveContract((int) $validated['employee_id'], $attendanceDate)) {
            return $this->validationErrorResponse(
                $request,
                'employee_id',
                'El empleado no cuenta con un contrato activo vigente para registrar asistencia.'
            );
        }

        // REGLA DE NEGOCIO: Calcular tipo automático (Entrada/Salida) intercalado
        $ultimoRegistro = Attendance::where('employee_id', $validated['employee_id'])
            ->where('date', $validated['date'])
            ->orderBy('time', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if ($ultimoRegistro && $ultimoRegistro->type === 'Entrada') {
            $validated['type'] = 'Salida';
        } else {
            $validated['type'] = 'Entrada';
        }

        $attendance = Attendance::create($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Asistencia registrada correctamente', 'attendance' => $this->attendancePayload($attendance)]);
        }

        return redirect()->route('admin.attendances.index')->with('success', 'Asistencia registrada');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $employees = Employee::get()->mapWithKeys(function ($emp) {
            return [$emp->id => $emp->names . ' ' . $emp->last_names . ' - ' . $emp->dni];
        });

        $shifts = $this->orderedShifts();
        $shiftOptions = $this->buildShiftOptions($shifts);
        $matchedShift = $this->findShiftByLabel($attendance->shift, $shifts);
        $selectedShift = $matchedShift ? $this->formatShiftLabel($matchedShift) : $attendance->shift;

        if ($attendance->shift && ! $matchedShift && ! $shiftOptions->contains('value', $attendance->shift)) {
            $shiftOptions->push([
                'value' => $attendance->shift,
                'label' => $attendance->shift,
                'start' => null,
                'end' => null,
            ]);
        }

        $editBlockedReason = $this->editBlockReason($attendance, $shifts);

        return view('admin.attendances.edit', compact('attendance', 'employees', 'shiftOptions', 'selectedShift', 'editBlockedReason'));
    }

    public function update(Request $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $shifts = $this->orderedShifts();

        // Req. 17: Impedir editar si la hora actual está fuera del horario del turno asignado al registro
        if ($editBlockedReason = $this->editBlockReason($attendance, $shifts)) {
            return $this->validationErrorResponse($request, 'time', $editBlockedReason);
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'time' => 'required',
            'shift' => 'nullable|string|max:50',
            'type' => 'required|in:Entrada,Salida', // Al editar sí permitimos cambiar el tipo manualmente
            'status' => 'required|in:Presente,Ausente',
            'notes' => 'nullable|string',
        ]);

        $attendanceDate = Carbon::parse($validated['date'], 'America/Lima')->startOfDay();

        // Req. 22: Bloquear marcaciones los domingos (permitir sábados)
        if ($weekendMessage = $this->weekendBlockMessage($attendanceDate)) {
            return $this->validationErrorResponse($request, 'date', $weekendMessage);
        }

        // Req. 02 y 23: Exigir contrato activo vigente
        if (! $this->hasActiveContract((int) $validated['employee_id'], $attendanceDate)) {
            return $this->validationErrorResponse(
                $request,
                'employee_id',
                'El empleado no cuenta con un contrato activo vigente para la fecha indicada.'
            );
        }

        // Req. 17: Coherencia entre la hora registrada y el rango horario real del turno en la tabla shifts
        $selectedShiftModel = $this->findShiftByLabel($validated['shift'] ?? null, $shifts);
        if ($selectedShiftModel && ! $this->isTimeWithinShift($validated['time'], $selectedShiftModel, true)) {
            $shiftLabel = $this->formatShiftLabel($selectedShiftModel);

            return $this->validationErrorResponse(
                $request,
                'time',
                "La hora ingresada no corresponde al rango horario del turno seleccionado ({$shiftLabel})."
            );
        }

        $attendance->update($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Asistencia actualizada correctamente', 'attendance' => $this->attendancePayload($attendance->fresh('employee'))]);
        }

        return redirect()->route('admin.attendances.index')->with('success', 'Asistencia actualizada');
    }

    public function destroy(string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Asistencia eliminada']);
        }

        return redirect()->route('admin.attendances.index')->with('success', 'Asistencia eliminada');
    }

    public function kiosk()
    {
        return view('admin.attendances.kiosk');
    }

    public function processKiosk(Request $request)
    {
        $request->validate([
            'dni' => 'required|string',
            'password' => 'required|string',
        ]);

        $employee = \App\Models\Employee::where('dni', $request->dni)->where('status', 'Activo')->first();

        if (!$employee || !\Illuminate\Support\Facades\Hash::check($request->password, $employee->password)) {
            return response()->json(['message' => 'DNI o contraseña incorrectos, o empleado inactivo.'], 401);
        }

        $now = Carbon::now('America/Lima');

        // Req. 22: Bloquear marcaciones los domingos (permitir sábados)
        if ($weekendMessage = $this->weekendBlockMessage($now)) {
            return response()->json(['message' => $weekendMessage], 422);
        }

        // Req. 02 y 23: Bloquear marcación si el empleado no tiene contrato activo vigente
        if (! $this->hasActiveContract($employee->id, $now)) {
            return response()->json([
                'message' => 'No puede marcar asistencia porque no cuenta con un contrato activo vigente.',
            ], 422);
        }

        $date = $now->format('Y-m-d');
        $time = $now->format('H:i:s');

        $ultimoRegistro = Attendance::where('employee_id', $employee->id)
            ->where('date', $date)
            ->orderBy('time', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $tipo = ($ultimoRegistro && $ultimoRegistro->type === 'Entrada') ? 'Salida' : 'Entrada';
        $matchedShift = $this->resolveShiftForTime($now);
        $turno = $matchedShift ? $this->formatShiftLabel($matchedShift) : null;

        Attendance::create([
            'employee_id' => $employee->id,
            'date' => $date,
            'time' => $time,
            'shift' => $turno,
            'type' => $tipo,
            'status' => 'Presente',
            'notes' => 'Marcación vía Kiosco',
        ]);

        return response()->json([
            'employee_name' => $employee->names . ' ' . $employee->last_names,
            'photo' => $this->getKioskPhotoUrl($employee->photo),
            'type' => $tipo,
            'time' => \Carbon\Carbon::parse($time)->format('h:i A')
        ]);
    }

    private function getKioskPhotoUrl(?string $photo): string
    {
        if (empty($photo) || preg_match('/^[A-Za-z]:[\\\\\\/]/', $photo)) {
            return asset('images/default-avatar.png');
        }
        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://') || str_starts_with($photo, '/')) {
            return $photo;
        }
        return asset($photo);
    }

    private function attendancePayload(Attendance $attendance): array
    {
        return [
            'id' => $attendance->id,
            'employee_name' => optional($attendance->employee)->names . ' ' . optional($attendance->employee)->last_names,
            'dni' => optional($attendance->employee)->dni,
            'date' => $attendance->date->format('d/m/Y'),
            'time' => Carbon::parse($attendance->time)->format('h:i A'),
            'shift' => $attendance->shift ?? '-',
            'type' => $attendance->type,
            'status' => $attendance->status,
        ];
    }

    private function hasActiveContract(int $employeeId, CarbonInterface $date): bool
    {
        return Contract::query()
            ->where('employee_id', $employeeId)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->where(function ($query) use ($date) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $date->toDateString());
            })
            ->exists();
    }

    private function weekendBlockMessage(CarbonInterface $date): ?string
    {
        if ($date->isSunday()) {
            return 'No se permiten marcaciones de asistencia los domingos.';
        }

        return null;
    }

    private function orderedShifts(): Collection
    {
        return Shift::query()
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    private function formatShiftLabel(Shift $shift): string
    {
        $start = substr((string) $shift->start_time, 0, 5);
        $end = substr((string) $shift->end_time, 0, 5);
        $formatted = "{$shift->name} ({$start} - {$end})";

        return mb_strlen($formatted) <= 50
            ? $formatted
            : mb_substr($shift->name, 0, 50);
    }

    private function buildShiftOptions(Collection $shifts): Collection
    {
        return $shifts->map(function (Shift $shift) {
            $start = substr((string) $shift->start_time, 0, 5);
            $end = substr((string) $shift->end_time, 0, 5);

            return [
                'value' => $this->formatShiftLabel($shift),
                'label' => "{$shift->name} ({$start} - {$end})",
                'start' => $start,
                'end' => $end,
            ];
        })->values();
    }

    private function findShiftByLabel(?string $shiftLabel, ?Collection $shifts = null): ?Shift
    {
        if (! $shiftLabel) {
            return null;
        }

        $shifts ??= $this->orderedShifts();
        $normalized = mb_strtolower(trim($shiftLabel));

        foreach ($shifts as $shift) {
            if (
                mb_strtolower($this->formatShiftLabel($shift)) === $normalized
                || mb_strtolower($shift->name) === $normalized
            ) {
                return $shift;
            }
        }

        foreach ($shifts as $shift) {
            if (str_starts_with($normalized, mb_strtolower($shift->name) . ' (')) {
                return $shift;
            }
        }

        return null;
    }

    private function resolveShiftForTime(CarbonInterface|string $time, ?Collection $shifts = null): ?Shift
    {
        $shifts ??= $this->orderedShifts();

        foreach ($shifts as $shift) {
            if ($this->isTimeWithinShift($time, $shift, false)) {
                return $shift;
            }
        }

        return null;
    }

    private function isTimeWithinShift(CarbonInterface|string $time, Shift $shift, bool $inclusiveEnd = false): bool
    {
        $minutes = $this->timeToMinutes($time);
        $startMinutes = $this->timeToMinutes($shift->start_time);
        $endMinutes = $this->timeToMinutes($shift->end_time);

        if ($startMinutes < $endMinutes) {
            return $inclusiveEnd
                ? ($minutes >= $startMinutes && $minutes <= $endMinutes)
                : ($minutes >= $startMinutes && $minutes < $endMinutes);
        }

        // Turno que cruza medianoche (start_time > end_time, ej. 22:00 - 06:00)
        return $inclusiveEnd
            ? ($minutes >= $startMinutes || $minutes <= $endMinutes)
            : ($minutes >= $startMinutes || $minutes < $endMinutes);
    }

    private function timeToMinutes(CarbonInterface|string $time): int
    {
        $parsed = $time instanceof CarbonInterface
            ? $time
            : Carbon::parse((string) $time, 'America/Lima');

        return ($parsed->hour * 60) + $parsed->minute;
    }

    private function editBlockReason(Attendance $attendance, ?Collection $shifts = null): ?string
    {
        $now = Carbon::now('America/Lima');
        $recordDate = $attendance->date instanceof CarbonInterface
            ? $attendance->date->toDateString()
            : Carbon::parse($attendance->date, 'America/Lima')->toDateString();

        $shift = $this->findShiftByLabel($attendance->shift, $shifts);

        if (! $shift) {
            if ($recordDate !== $now->toDateString()) {
                return 'No se permite editar asistencias de fechas distintas al día actual cuando no tienen un turno configurado.';
            }

            return null;
        }

        $startTime = substr((string) $shift->start_time, 0, 5);
        $endTime = substr((string) $shift->end_time, 0, 5);
        $startMinutes = $this->timeToMinutes($startTime);
        $endMinutes = $this->timeToMinutes($endTime);
        $recordMinutes = $this->timeToMinutes($attendance->time);

        if ($startMinutes < $endMinutes) {
            $windowStart = Carbon::parse($recordDate . ' ' . $startTime, 'America/Lima');
            $windowEnd = Carbon::parse($recordDate . ' ' . $endTime, 'America/Lima');
        } elseif ($recordMinutes <= $endMinutes) {
            // Marcación de madrugada perteneciente al turno que cruza medianoche iniciado el día previo
            $windowStart = Carbon::parse($recordDate . ' ' . $startTime, 'America/Lima')->subDay();
            $windowEnd = Carbon::parse($recordDate . ' ' . $endTime, 'America/Lima');
        } else {
            // Marcación nocturna cuyo turno cruza medianoche y termina al día siguiente
            $windowStart = Carbon::parse($recordDate . ' ' . $startTime, 'America/Lima');
            $windowEnd = Carbon::parse($recordDate . ' ' . $endTime, 'America/Lima')->addDay();
        }

        if ($now->lt($windowStart) || $now->gt($windowEnd)) {
            $shiftLabel = $this->formatShiftLabel($shift);

            return "No se permite editar esta asistencia porque la hora actual ({$now->format('H:i')}) está fuera del horario del turno asignado ({$shiftLabel}, del {$windowStart->format('d/m/Y H:i')} al {$windowEnd->format('d/m/Y H:i')}).";
        }

        return null;
    }

    private function validationErrorResponse(Request $request, string $field, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['errors' => [$field => [$message]]], 422);
        }

        return redirect()->back()->withInput()->withErrors([$field => $message]);
    }
}