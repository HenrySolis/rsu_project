<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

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

            // 3. Ordenar por fecha y hora descendente (más recientes arriba)
            $query->orderBy('date', 'desc')->orderBy('time', 'desc');

            $attendances = $query->get()->map(function ($attendance) {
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
            ->withContractOn(now())
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(function ($emp) {
                return [$emp->id => $emp->names . ' ' . $emp->last_names . ' - ' . $emp->dni];
            });

        return view('admin.attendances.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
            'shift' => 'nullable|string|max:50',
            'status' => 'required|in:Presente,Ausente',
            'notes' => 'nullable|string|max:500',
        ], $this->messages());

        $this->assertAttendanceRules($validated);

        // REGLA DE NEGOCIO: Calcular tipo automático (Entrada/Salida) intercalado
        $ultimoRegistro = Attendance::where('employee_id', $validated['employee_id'])
            ->where('date', $validated['date'])
            ->orderBy('time', 'desc')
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

        return view('admin.attendances.edit', compact('attendance', 'employees'));
    }

    public function update(Request $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
            'shift' => 'nullable|string|max:50',
            'type' => 'required|in:Entrada,Salida', // Al editar sí permitimos cambiar el tipo manualmente
            'status' => 'required|in:Presente,Ausente',
            'notes' => 'nullable|string|max:500',
        ], $this->messages());

        $this->assertAttendanceRules($validated, $attendance->id);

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
        $request->merge(['dni' => trim((string) $request->input('dni'))]);

        $request->validate([
            'dni' => 'required|digits:8',
            'password' => 'required|string|max:60',
        ], [
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
        ]);

        $employee = \App\Models\Employee::where('dni', $request->dni)->where('status', 'Activo')->first();

        if (!$employee || !\Illuminate\Support\Facades\Hash::check($request->password, $employee->password)) {
            return response()->json(['message' => 'DNI o contraseña incorrectos, o empleado inactivo.'], 401);
        }

        // Solo puede marcar personal con contrato vigente.
        if (! $employee->hasContractOn(now())) {
            return response()->json(['message' => 'No tiene un contrato vigente. Comuníquese con Recursos Humanos.'], 403);
        }

        // Evita dobles marcaciones por clics repetidos.
        $cooldown = (int) config('rsu.attendance.cooldown_seconds', 60);
        $last = Attendance::where('employee_id', $employee->id)->where('notes', 'Marcación vía Kiosco')->latest('id')->first();
        if ($last && $last->created_at && $last->created_at->diffInSeconds(now()) < $cooldown) {
            $wait = $cooldown - (int) $last->created_at->diffInSeconds(now());
            return response()->json(['message' => "Ya registró una marcación hace instantes. Espere {$wait} segundos para marcar de nuevo."], 429);
        }

        $date = \Carbon\Carbon::now()->format('Y-m-d');
        $time = \Carbon\Carbon::now()->format('H:i:s');

        $ultimoRegistro = Attendance::where('employee_id', $employee->id)
            ->where('date', $date)
            ->orderBy('time', 'desc')
            ->first();

        $tipo = ($ultimoRegistro && $ultimoRegistro->type === 'Entrada') ? 'Salida' : 'Entrada';

        $horaActual = \Carbon\Carbon::now()->hour;
        if ($horaActual >= 6 && $horaActual < 14) {
            $turno = 'Mañana (06:00 - 14:00)';
        } elseif ($horaActual >= 14 && $horaActual < 22) {
            $turno = 'Tarde (14:00 - 22:00)';
        } else {
            $turno = 'Noche (22:00 - 06:00)';
        }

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

    private function messages(): array
    {
        return [
            'time.date_format' => 'La hora debe tener el formato HH:MM.',
        ];
    }

    /**
     * Reglas de negocio de la asistencia manual.
     * Lanza ValidationException (422) si se incumple alguna.
     */
    private function assertAttendanceRules(array $data, ?int $ignoreId = null): void
    {
        $when = Carbon::parse($data['date'].' '.$data['time']);

        $employee = Employee::find($data['employee_id']);
        if (! $employee || ! $employee->hasContractOn($data['date'])) {
            throw ValidationException::withMessages(['employee_id' => 'El personal no tiene un contrato vigente en la fecha indicada; no se puede registrar su asistencia.']);
        }

        if ($when->isFuture()) {
            throw ValidationException::withMessages(['time' => 'No se puede registrar una asistencia en una fecha u hora futura.']);
        }

        $sameDay = Attendance::where('employee_id', $data['employee_id'])
            ->whereDate('date', $data['date'])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId));

        if ($data['status'] === 'Ausente') {
            if ((clone $sameDay)->where('status', 'Presente')->exists()) {
                throw ValidationException::withMessages(['status' => 'Ese día el personal ya tiene marcaciones de asistencia; no puede figurar como ausente.']);
            }
            if ((clone $sameDay)->where('status', 'Ausente')->exists()) {
                throw ValidationException::withMessages(['status' => 'El personal ya tiene una ausencia registrada ese día.']);
            }
        } elseif ((clone $sameDay)->where('status', 'Ausente')->exists()) {
            throw ValidationException::withMessages(['status' => 'Ese día el personal figura como ausente. Elimine primero la ausencia.']);
        }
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
}