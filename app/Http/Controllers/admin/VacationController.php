<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Vacation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VacationController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $vacations = Vacation::with('employee')
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn (Vacation $v) => $this->payload($v));

            return response()->json(['data' => $vacations]);
        }

        return view('admin.vacations.index');
    }

    public function create()
    {
        return view('admin.vacations.create', ['employees' => $this->eligibleEmployees()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateVacation($request);
        $this->assertBusinessRules($validated);

        $validated['status'] = Vacation::PENDING;
        $vacation = Vacation::create($validated);

        return response()->json([
            'message' => 'Solicitud de vacaciones registrada como pendiente',
            'vacation' => $this->payload($vacation),
        ]);
    }

    public function edit(string $id)
    {
        $vacation = Vacation::findOrFail($id);

        if ($vacation->status !== Vacation::PENDING) {
            return $this->fail('Solo las solicitudes pendientes pueden editarse.');
        }

        // Al editar se incluye al personal de la solicitud aunque ya no cumpla el filtro.
        $employees = $this->eligibleEmployees($vacation->employee_id);

        return view('admin.vacations.edit', compact('vacation', 'employees'));
    }

    public function update(Request $request, string $id)
    {
        $vacation = Vacation::findOrFail($id);

        if ($vacation->status !== Vacation::PENDING) {
            return $this->fail('Solo las solicitudes pendientes pueden editarse.');
        }

        $validated = $this->validateVacation($request);
        $this->assertBusinessRules($validated, $vacation->id);

        $vacation->update($validated);

        return response()->json([
            'message' => 'Solicitud de vacaciones actualizada',
            'vacation' => $this->payload($vacation->fresh('employee')),
        ]);
    }

    public function destroy(string $id)
    {
        $vacation = Vacation::findOrFail($id);

        if ($vacation->status === Vacation::APPROVED) {
            return $this->fail('No se puede eliminar una solicitud aprobada.');
        }

        $vacation->delete();

        return response()->json(['message' => 'Solicitud eliminada']);
    }

    public function approve(string $id)
    {
        $vacation = Vacation::with('employee')->findOrFail($id);

        if ($vacation->status !== Vacation::PENDING) {
            return $this->fail('Solo se pueden aprobar solicitudes pendientes.');
        }

        $available = $vacation->employee->vacationDaysAvailable($vacation->start_date->year);

        if ($vacation->days > $available) {
            return $this->fail("El personal solo tiene {$available} día(s) disponibles en {$vacation->start_date->year}; solicitó {$vacation->days}.");
        }

        // Los días aprobados se descuentan automáticamente (disponibles = total anual - aprobados).
        $vacation->update(['status' => Vacation::APPROVED]);

        return response()->json(['message' => 'Solicitud aprobada. Se descontaron ' . $vacation->days . ' día(s) de sus vacaciones disponibles.']);
    }

    public function reject(string $id)
    {
        $vacation = Vacation::findOrFail($id);

        if ($vacation->status !== Vacation::PENDING) {
            return $this->fail('Solo se pueden rechazar solicitudes pendientes.');
        }

        $vacation->update(['status' => Vacation::REJECTED]);

        return response()->json(['message' => 'Solicitud rechazada. No se descontaron días.']);
    }

    private function eligibleEmployees(?int $includeId = null)
    {
        return Employee::canRequestVacation()
            ->when($includeId, fn ($q) => $q->orWhere('id', $includeId))
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(fn ($e) => [$e->id => $e->names . ' ' . $e->last_names . ' - ' . $e->dni]);
    }

    private function validateVacation(Request $request): array
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'days' => 'required|integer|min:1|max:' . (int) config('rsu.vacations.days_per_year', 30),
            'start_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:500',
        ], [
            'employee_id.required' => 'Seleccione al personal.',
            'days.required' => 'Ingrese los días solicitados.',
            'days.min' => 'Debe solicitar al menos 1 día.',
            'days.max' => 'No se pueden solicitar más de :max días.',
            'start_date.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
        ]);

        // Fecha fin = inicio + días - 1 (el campo del formulario es solo informativo).
        $validated['end_date'] = Carbon::parse($validated['start_date'])
            ->addDays($validated['days'] - 1)
            ->toDateString();

        return $validated;
    }

    private function assertBusinessRules(array $data, ?int $ignoreId = null): void
    {
        $employee = Employee::canRequestVacation()->find($data['employee_id']);

        if (! $employee) {
            throw ValidationException::withMessages([
                'employee_id' => ['Solo personal activo con contrato nombrado o permanente puede solicitar vacaciones.'],
            ]);
        }

        $overlap = Vacation::where('employee_id', $employee->id)
            ->whereIn('status', [Vacation::PENDING, Vacation::APPROVED])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => ['Las fechas coinciden con otra solicitud ' . strtolower($overlap->status) . ' (' .
                    $overlap->start_date->format('d/m/Y') . ' - ' . $overlap->end_date->format('d/m/Y') . ').'],
            ]);
        }

        $year = Carbon::parse($data['start_date'])->year;
        $available = $employee->vacationDaysAvailable($year);

        if ($data['days'] > $available) {
            throw ValidationException::withMessages([
                'days' => ["El personal solo tiene {$available} día(s) de vacaciones disponibles en {$year}."],
            ]);
        }
    }

    private function fail(string $message)
    {
        return response()->json(['message' => $message], 422);
    }

    private function payload(Vacation $v): array
    {
        $emp = $v->employee;

        return [
            'id' => $v->id,
            'dni' => $emp->dni ?? '',
            'employee_name' => $emp ? $emp->names . ' ' . $emp->last_names : '',
            'request_date' => $v->created_at->format('d/m/Y'),
            'start_date' => $v->start_date->format('d/m/Y'),
            'end_date' => $v->end_date->format('d/m/Y'),
            'days' => $v->days,
            'status' => $v->status,
            'available' => $emp ? $emp->vacationDaysAvailable($v->start_date->year) : 0,
            'notes' => $v->notes ?: '-',
        ];
    }
}
