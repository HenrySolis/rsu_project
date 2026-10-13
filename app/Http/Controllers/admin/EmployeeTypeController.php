<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeType;
use Illuminate\Http\Request;

class EmployeeTypeController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $employeeTypes = EmployeeType::query()
                ->orderBy('name')
                ->get()
                ->map(fn (EmployeeType $employeeType) => $this->employeeTypePayload($employeeType));

            return response()->json(['data' => $employeeTypes]);
        }

        return view('admin.employeetypes.index');
    }

    public function create()
    {
        return view('admin.employeetypes.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:employee_types,name',
            'description' => 'nullable|string|max:255',
        ]);

        $employeeType = EmployeeType::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Tipo de personal registrado',
                'employeeType' => $this->employeeTypePayload($employeeType),
            ]);
        }

        return redirect()->route('admin.employeetypes.index')->with('success', 'Tipo de personal registrado');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $employeeType = EmployeeType::findOrFail($id);

        return view('admin.employeetypes.edit', compact('employeeType'));
    }

    public function update(Request $request, string $id)
    {
        $employeeType = EmployeeType::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:employee_types,name,'.$employeeType->id,
            'description' => 'nullable|string|max:255',
        ]);

        // Los cargos predefinidos conservan su nombre: la lógica del sistema depende de él (licencia, programación).
        if (in_array(strtolower($employeeType->name), ['conductor', 'ayudante'], true)) {
            $validated['name'] = $employeeType->name;
        }

        $employeeType->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Tipo de personal actualizado',
                'employeeType' => $this->employeeTypePayload($employeeType->fresh()),
            ]);
        }

        return redirect()->route('admin.employeetypes.index')->with('success', 'Tipo de personal actualizado');
    }

    public function destroy(string $id)
    {
        $employeeType = EmployeeType::findOrFail($id);
        
        // Regla de negocio: Validar que no se eliminen "Conductor" ni "Ayudante"
        $protectedTypes = ['Conductor', 'Ayudante', 'conductor', 'ayudante'];
        if (in_array(strtolower($employeeType->name), $protectedTypes)) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['message' => 'No se puede eliminar un cargo predefinido del sistema'], 403);
            }
            return redirect()->route('admin.employeetypes.index')->with('error', 'No se puede eliminar un cargo predefinido');
        }

        try {
            $employeeType->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            // El código 23000 de SQL captura la violación de integridad por llave foránea
            if ($e->getCode() == 23000) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => 'No se puede eliminar este tipo de personal porque ya existen empleados asignados a él.'], 403);
                }
                return redirect()->route('admin.employeetypes.index')->with('error', 'No se puede eliminar porque hay personal asignado.');
            }
            throw $e;
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Tipo de personal eliminado']);
        }

        return redirect()->route('admin.employeetypes.index')->with('success', 'Tipo de personal eliminado');
    }

    private function employeeTypePayload(EmployeeType $employeeType): array
    {
        return [
            'id' => $employeeType->id,
            'name' => $employeeType->name,
            'description' => $employeeType->description,
            'created_at' => optional($employeeType->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($employeeType->updated_at)->format('Y-m-d H:i'),
        ];
    }
}