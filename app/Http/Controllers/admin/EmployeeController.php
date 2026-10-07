<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $employees = Employee::with('employeeType')
                ->orderBy('last_names')
                ->get()
                ->map(fn (Employee $employee) => $this->employeePayload($employee));

            return response()->json(['data' => $employees]);
        }

        return view('admin.employees.index');
    }

    public function create()
    {
        // Enviamos los tipos de personal a la vista para el <select>
        $employeeTypes = EmployeeType::pluck('name', 'id');
        return view('admin.employees.create', compact('employeeTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_type_id' => 'required|exists:employee_types,id',
            'dni' => 'required|numeric|digits:8|unique:employees,dni',
            'license' => ['nullable', 'regex:/^[A-Za-z]\d{8}$/'],
            'names' => 'required|string|max:100',
            'last_names' => 'required|string|max:100',
            'birth_date' => 'required|date',
            'phone' => ['nullable', 'regex:/^9\d{8}$/'], // Validación: Empieza con 9 y tiene 8 dígitos más
            'email' => 'required|email|max:150|unique:employees,email',
            'password' => 'required|string|min:6',
            'address' => 'required|string|max:255',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ], $this->getValidationMessages());

        $type = EmployeeType::find($validated['employee_type_id']);
        if (strtolower($type->name) === 'conductor' && empty($validated['license'])) {
            return response()->json(['errors' => ['license' => ['El personal de tipo Conductor debe registrar su número de licencia.']]], 422);
        }

        $photo = $this->storePhoto($request);

        $employee = Employee::create([
            'employee_type_id' => $validated['employee_type_id'],
            'dni' => $validated['dni'],
            'license' => strtolower($type->name) === 'conductor' ? strtoupper($validated['license']) : null,
            'names' => $validated['names'],
            'last_names' => $validated['last_names'],
            'birth_date' => $validated['birth_date'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'address' => $validated['address'],
            'status' => 'Activo', // Al crear, SIEMPRE es Activo
            'photo' => $photo,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Personal registrado correctamente', 'employee' => $this->employeePayload($employee)]);
        }
        return redirect()->route('admin.employees.index')->with('success', 'Personal registrado');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $employee = Employee::findOrFail($id);
        $employeeTypes = EmployeeType::pluck('name', 'id');
        return view('admin.employees.edit', compact('employee', 'employeeTypes'));
    }

    public function update(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'employee_type_id' => 'required|exists:employee_types,id',
            'dni' => ['required', 'numeric', 'digits:8', \Illuminate\Validation\Rule::unique('employees')->ignore($employee->id)],
            'license' => ['nullable', 'regex:/^[A-Za-z]\d{8}$/'],
            'names' => 'required|string|max:100',
            'last_names' => 'required|string|max:100',
            'birth_date' => 'required|date',
            'phone' => ['nullable', 'regex:/^9\d{8}$/'], // Validación: Empieza con 9 y tiene 8 dígitos más
            'email' => ['required', 'email', 'max:150', \Illuminate\Validation\Rule::unique('employees')->ignore($employee->id)],
            'password' => 'nullable|string|min:6',
            'address' => 'required|string|max:255',
            'status' => 'required|in:Activo,Inactivo',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ], $this->getValidationMessages());

        $type = EmployeeType::find($validated['employee_type_id']);
        if (strtolower($type->name) === 'conductor' && empty($validated['license'])) {
            return response()->json(['errors' => ['license' => ['El personal de tipo Conductor debe registrar su número de licencia.']]], 422);
        }

        $photo = $employee->photo;
        if ($request->hasFile('photo')) {
            $this->deleteStoredPhoto($employee->photo);
            $photo = $this->storePhoto($request);
        }

        $dataToUpdate = [
            'employee_type_id' => $validated['employee_type_id'],
            'dni' => $validated['dni'],
            'license' => strtolower($type->name) === 'conductor' ? strtoupper($validated['license']) : null,
            'names' => $validated['names'],
            'last_names' => $validated['last_names'],
            'birth_date' => $validated['birth_date'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'],
            'address' => $validated['address'],
            'status' => $validated['status'], // Aquí sí se permite actualizar el estado
            'photo' => $photo,
        ];

        if (!empty($validated['password'])) {
            $dataToUpdate['password'] = Hash::make($validated['password']);
        }

        $employee->update($dataToUpdate);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'Personal actualizado correctamente', 'employee' => $this->employeePayload($employee->fresh('employeeType'))]);
        }
        return redirect()->route('admin.employees.index')->with('success', 'Personal actualizado');
    }

    public function changeStatus(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->update(['status' => 'Inactivo']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'El personal ha sido dado de baja']);
        }
        return redirect()->back();
    }

    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);
        
        try {
            $this->deleteStoredPhoto($employee->photo);
            $employee->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() == 23000) {
                return response()->json(['message' => 'No se puede eliminar el personal porque tiene registros vinculados (ej. contratos).'], 403);
            }
            throw $e;
        }

        return response()->json(['message' => 'Personal eliminado correctamente']);
    }

    private function storePhoto(Request $request): string
    {
        if (!$request->hasFile('photo')) {
            return '';
        }
        $image = $request->file('photo')->store('employee_photos', 'public');
        return Storage::url($image);
    }

    private function deleteStoredPhoto(?string $photo): void
    {
        if (empty($photo) || !str_contains($photo, '/storage/')) {
            return;
        }
        $path = ltrim(str_replace('/storage/', '', parse_url($photo, PHP_URL_PATH) ?? ''), '/');
        if ($path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    private function employeePayload(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'photo' => $this->photoUrl($employee->photo),
            'dni' => $employee->dni,
            'full_name' => $employee->names . ' ' . $employee->last_names,
            'email' => $employee->email,
            'type' => optional($employee->employeeType)->name,
            'status' => $employee->status,
            'created_at' => optional($employee->created_at)->format('Y-m-d H:i'),
        ];
    }

    // --- MÉTODOS PRIVADOS DE APOYO ---

    private function getValidationMessages()
    {
        return [
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'phone.regex' => 'El número de celular debe tener 9 dígitos y empezar con el número 9.',
            'photo.uploaded' => 'Error al subir la foto. Verifica que el archivo no supere los 2MB de peso.',
            'photo.max' => 'La foto es demasiado pesada. El límite es 2MB.',
            'photo.mimes' => 'La foto debe ser formato jpg, jpeg, png o webp.',
            'license.regex' => 'La licencia debe tener 1 letra seguida de 8 números.',
            'dni.digits' => 'El DNI debe tener exactamente 8 números.',
            'dni.unique' => 'Este DNI ya se encuentra registrado.',
            'email.unique' => 'Este correo ya se encuentra registrado en el sistema.'
        ];
    }

    private function photoUrl(?string $photo): string
    {
        if (empty($photo) || preg_match('/^[A-Za-z]:[\\\\\\/]/', $photo)) {
            return asset('images/default-avatar.png'); // Asegúrate de tener una imagen genérica aquí
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://') || str_starts_with($photo, '/')) {
            return $photo;
        }
        return asset($photo);
    }
}