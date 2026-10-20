<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\VacationRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VacationRequestController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->integer('year', now()->year);

        if ($request->ajax()) {
            $requests = VacationRequest::with('employee')
                ->where('year', $year)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (VacationRequest $vacation) => $this->payload($vacation));

            return response()->json(['data' => $requests]);
        }

        return view('admin.vacations.index', compact('year'));
    }

    public function create()
    {
        $employees = $this->eligibleEmployees()
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(fn (Employee $employee) => [
                $employee->id => $employee->names.' '.$employee->last_names.' - '.$employee->dni,
            ]);

        return view('admin.vacations.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);
        $this->validateBusinessRules($validated);
        $validated['year'] = Carbon::parse($validated['start_date'])->year;
        $validated['status'] = 'Pendiente';

        $vacation = VacationRequest::create($validated);

        return response()->json([
            'message' => 'Solicitud de vacaciones registrada correctamente.',
            'vacation' => $this->payload($vacation->load('employee')),
        ]);
    }

    public function edit(VacationRequest $vacation)
    {
        abort_unless($vacation->status === 'Pendiente', 403, 'Solo se pueden editar solicitudes pendientes.');

        $employees = $this->eligibleEmployees()
            ->orWhere(function ($query) use ($vacation) {
                $query->where('id', $vacation->employee_id);
            })
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(fn (Employee $employee) => [
                $employee->id => $employee->names.' '.$employee->last_names.' - '.$employee->dni,
            ]);

        return view('admin.vacations.edit', compact('vacation', 'employees'));
    }

    public function update(Request $request, VacationRequest $vacation)
    {
        abort_unless($vacation->status === 'Pendiente', 403, 'Solo se pueden editar solicitudes pendientes.');

        $validated = $this->validateRequest($request);
        $this->validateBusinessRules($validated, $vacation->id);
        $validated['year'] = Carbon::parse($validated['start_date'])->year;

        $vacation->update($validated);

        return response()->json([
            'message' => 'Solicitud de vacaciones actualizada correctamente.',
            'vacation' => $this->payload($vacation->fresh('employee')),
        ]);
    }

    public function approve(VacationRequest $vacation)
    {
        return DB::transaction(function () use ($vacation) {
            $vacation = VacationRequest::whereKey($vacation->id)->lockForUpdate()->firstOrFail();
            abort_unless($vacation->status === 'Pendiente', 422, 'Solo se pueden aprobar solicitudes pendientes.');

            $employee = Employee::whereKey($vacation->employee_id)->lockForUpdate()->firstOrFail();
            $this->validateEligibility($employee, $vacation->start_date, $vacation->end_date);
            $this->validateNoOverlap($employee->id, $vacation->start_date, $vacation->end_date, $vacation->id);

            $availableDays = $this->availableDays($employee->id, $vacation->year);
            if ($vacation->days_requested > $availableDays) {
                throw ValidationException::withMessages([
                    'days_requested' => ["Saldo insuficiente. Días disponibles para {$vacation->year}: {$availableDays} de ".VacationRequest::ANNUAL_DAYS.'.'],
                ]);
            }

            $vacation->update(['status' => 'Aprobada']);

            return response()->json([
                'message' => 'Solicitud aprobada. Saldo restante: '.($availableDays - $vacation->days_requested).' días.',
            ]);
        });
    }

    public function reject(VacationRequest $vacation)
    {
        abort_unless($vacation->status === 'Pendiente', 422, 'Solo se pueden rechazar solicitudes pendientes.');
        $vacation->update(['status' => 'Rechazada']);

        return response()->json(['message' => 'Solicitud rechazada. No se descontaron días.']);
    }

    public function destroy(VacationRequest $vacation)
    {
        abort_unless($vacation->status === 'Pendiente', 403, 'Solo se pueden eliminar solicitudes pendientes.');
        $vacation->delete();

        return response()->json(['message' => 'Solicitud eliminada correctamente.']);
    }

    private function validateRequest(Request $request): array
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'days_requested' => 'required|integer|min:1|max:'.VacationRequest::ANNUAL_DAYS,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:2000',
        ], [
            'employee_id.required' => 'Seleccione al personal.',
            'days_requested.required' => 'Ingrese los días solicitados.',
            'days_requested.integer' => 'Los días solicitados deben ser un número entero.',
            'days_requested.min' => 'Debe solicitar al menos un día.',
            'days_requested.max' => 'No puede solicitar más de '.VacationRequest::ANNUAL_DAYS.' días en el año.',
            'start_date.required' => 'Ingrese la fecha de inicio.',
            'end_date.required' => 'Ingrese la fecha de fin.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        if ($start->year !== $end->year) {
            throw ValidationException::withMessages([
                'end_date' => ['La solicitud debe estar dentro de un mismo año para calcular correctamente el saldo anual.'],
            ]);
        }

        return $validated;
    }

    private function validateBusinessRules(array $validated, ?int $vacationId = null): void
    {
        $employee = Employee::findOrFail($validated['employee_id']);
        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $this->validateEligibility($employee, $start, $end);
        $this->validateNoOverlap($employee->id, $start, $end, $vacationId);
    }

    private function validateEligibility(Employee $employee, Carbon $start, Carbon $end): void
    {
        $eligibleContract = Contract::where('employee_id', $employee->id)
            ->where('is_active', true)
            ->whereIn('type', ['Nombrado', 'Permanente'])
            ->whereDate('start_date', '<=', $start->toDateString())
            ->where(function ($query) use ($end) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $end->toDateString());
            })
            ->exists();

        if ($employee->status !== 'Activo' || ! $eligibleContract) {
            throw ValidationException::withMessages([
                'employee_id' => ['Solo el personal activo con contrato vigente Nombrado o Permanente durante todo el periodo puede solicitar vacaciones.'],
            ]);
        }
    }

    private function validateNoOverlap(int $employeeId, Carbon|string $start, Carbon|string $end, ?int $vacationId = null): void
    {
        $query = VacationRequest::where('employee_id', $employeeId)
            ->whereIn('status', ['Pendiente', 'Aprobada'])
            ->whereDate('start_date', '<=', Carbon::parse($end)->toDateString())
            ->whereDate('end_date', '>=', Carbon::parse($start)->toDateString());

        if ($vacationId) {
            $query->whereKeyNot($vacationId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_date' => ['El periodo coincide con otra solicitud pendiente o aprobada del personal seleccionado.'],
            ]);
        }
    }

    private function availableDays(int $employeeId, int $year): int
    {
        $approvedDays = VacationRequest::where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('status', 'Aprobada')
            ->sum('days_requested');

        return max(0, VacationRequest::ANNUAL_DAYS - $approvedDays);
    }

    private function eligibleEmployees()
    {
        return Employee::where('status', 'Activo')
            ->whereHas('contracts', function ($query) {
                $query->where('is_active', true)->whereIn('type', ['Nombrado', 'Permanente']);
            });
    }

    private function payload(VacationRequest $vacation): array
    {
        return [
            'id' => $vacation->id,
            'dni' => $vacation->employee->dni,
            'employee_name' => $vacation->employee->names.' '.$vacation->employee->last_names,
            'year' => $vacation->year,
            'created_at' => $vacation->created_at->format('d/m/Y'),
            'start_date' => $vacation->start_date->format('d/m/Y'),
            'end_date' => $vacation->end_date->format('d/m/Y'),
            'days_requested' => $vacation->days_requested,
            'status' => $vacation->status,
            'available_days' => $this->availableDays($vacation->employee_id, $vacation->year),
            'notes' => $vacation->notes,
        ];
    }
}
