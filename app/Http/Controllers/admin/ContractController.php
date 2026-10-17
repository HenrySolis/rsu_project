<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ContractController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $contracts = Contract::with('employee.employeeType')
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn (Contract $contract) => $this->contractPayload($contract));

            return response()->json(['data' => $contracts]);
        }

        return view('admin.contracts.index');
    }

    public function create()
    {
        // Traemos a los empleados activos y formateamos su nombre con el DNI
        $employees = Employee::where('status', 'Activo')
            ->orderBy('last_names')
            ->get()
            ->mapWithKeys(function ($emp) {
                return [$emp->id => $emp->names . ' ' . $emp->last_names . ' - ' . $emp->dni];
            });

        return view('admin.contracts.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateContract($request);
        
        $this->assertBusinessRules($validated);

        $contract = Contract::create($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Contrato registrado correctamente', 'contract' => $this->contractPayload($contract)]);
        }

        return redirect()->route('admin.contracts.index')->with('success', 'Contrato registrado');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $contract = Contract::findOrFail($id);
        $employees = Employee::get()->mapWithKeys(function ($emp) {
            return [$emp->id => $emp->names . ' ' . $emp->last_names . ' - ' . $emp->dni];
        });

        return view('admin.contracts.edit', compact('contract', 'employees'));
    }

    public function update(Request $request, string $id)
    {
        $contract = Contract::findOrFail($id);
        $validated = $this->validateContract($request);
        
        $this->assertBusinessRules($validated, $contract->id);

        $contract->update($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Contrato actualizado correctamente', 'contract' => $this->contractPayload($contract->fresh('employee.employeeType'))]);
        }

        return redirect()->route('admin.contracts.index')->with('success', 'Contrato actualizado');
    }

    public function destroy(string $id)
    {
        $contract = Contract::findOrFail($id);

        if ($contract->is_active) {
            return $this->failDelete('No se puede eliminar un contrato activo. Desactívelo primero.', 'admin.contracts.index');
        }

        // En lugar de borrar físicamente, la guía indica "desactivarlos" o eliminarlos según la interfaz.
        // Haremos un borrado físico, pero asegurándonos de que no rompa historial.
        $contract->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Contrato eliminado']);
        }

        return redirect()->route('admin.contracts.index')->with('success', 'Contrato eliminado');
    }

    // Funciones privadas de validación y reglas de negocio
    private function validateContract(Request $request): array
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'type' => 'required|in:Permanente,Nombrado,Eventual',
            'start_date' => 'required|date|after:2000-01-01',
            // La fecha de finalización es obligatoria solo si es Eventual y debe ser posterior al inicio
            'end_date' => 'nullable|required_if:type,Eventual|date|after:start_date',
            'salary' => 'required|numeric|gt:0|max:99999.99',
        ], [
            'end_date.required_if' => 'El contrato eventual requiere fecha de finalización.',
            'end_date.after' => 'La fecha de finalización debe ser posterior a la fecha de inicio.',
            'salary.gt' => 'El salario debe ser mayor que cero.',
            'salary.max' => 'El salario no puede superar S/ 99,999.99.',
            'start_date.after' => 'La fecha de inicio no es válida.',
        ]);

        // Los toggle/checkbox de HTML envían 'on' si están marcados o no se envían si no lo están
        $validated['is_active'] = $request->has('is_active');
        
        // Limpiamos la fecha fin si es Permanente/Nombrado por consistencia de base de datos
        if ($validated['type'] !== 'Eventual') {
            $validated['end_date'] = null;
        }

        return $validated;
    }

    /** Lanza ValidationException (422) si el contrato incumple alguna regla de negocio. */
    private function assertBusinessRules(array $validated, ?int $contractId = null): void
    {
        $errors = $this->checkBusinessRules($validated, $contractId);

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function checkBusinessRules(array $validated, ?int $contractId = null): ?array
    {
        // 0. Reglas básicas: personal activo y contrato vencido no puede quedar activo
        $employee = Employee::find($validated['employee_id']);
        if ($employee && $employee->status !== 'Activo' && ($contractId === null || $validated['is_active'])) {
            return ['employee_id' => ['No se puede contratar a personal inactivo.']];
        }

        if ($validated['is_active'] && ! empty($validated['end_date']) && Carbon::parse($validated['end_date'])->lt(today())) {
            return ['is_active' => ['El contrato ya venció; no puede marcarse como activo.']];
        }

        // 1. Regla: Una persona no puede tener más de 1 contrato activo al mismo tiempo
        if ($validated['is_active']) {
            $query = Contract::where('employee_id', $validated['employee_id'])
                ->where('is_active', true);
            
            if ($contractId) {
                $query->where('id', '!=', $contractId); // Excluir el contrato actual si estamos editando
            }

            if ($query->exists()) {
                return ['is_active' => ['El empleado ya posee un contrato activo en el sistema. Debe finalizarlo antes de activar uno nuevo.']];
            }
        }

        // 2. Regla: Contratos Eventuales requieren 2 meses de diferencia desde el término del último
        if ($validated['type'] === 'Eventual') {
            $query = Contract::where('employee_id', $validated['employee_id'])
                ->where('type', 'Eventual')
                ->whereNotNull('end_date')
                ->orderBy('end_date', 'desc');

            if ($contractId) {
                $query->where('id', '!=', $contractId);
            }

            $lastEventual = $query->first();

            if ($lastEventual) {
                $gapMonths = (int) config('rsu.contracts.temporary_gap_months', 2);
                $minStartDate = $lastEventual->end_date->copy()->addMonths($gapMonths);
                $newStartDate = Carbon::parse($validated['start_date']);

                if ($newStartDate->startOfDay() < $minStartDate->startOfDay()) {
                    return ['start_date' => [
                        'Según las normativas, deben transcurrir al menos ' . $gapMonths . ' meses tras finalizar un contrato eventual. ' . 
                        'Último cese: ' . $lastEventual->end_date->format('d/m/Y') . '. ' .
                        'Disponible desde: ' . $minStartDate->format('d/m/Y') . '.'
                    ]];
                }
            }
        }

        return null; // Todo en orden
    }

    private function contractPayload(Contract $contract): array
    {
        return [
            'id' => $contract->id,
            'employee_name' => optional($contract->employee)->names . ' ' . optional($contract->employee)->last_names,
            'dni' => optional($contract->employee)->dni,
            'type' => $contract->type,
            'start_date' => $contract->start_date->format('d/m/Y'),
            'end_date' => $contract->end_date ? $contract->end_date->format('d/m/Y') : '-',
            'salary' => 'S/ ' . number_format($contract->salary, 2),
            'position' => optional(optional($contract->employee)->employeeType)->name, // Cargo (Conductor/Ayudante)
            'is_active' => $contract->is_active,
        ];
    }
}