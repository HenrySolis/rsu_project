<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        $validated = $this->validateEmployee($request);

        $photo = $this->storePhoto($request);

        $employee = Employee::create([
            'employee_type_id' => $validated['employee_type_id'],
            'dni' => $validated['dni'],
            'license' => $validated['license'],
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

        $validated = $this->validateEmployee($request, $employee);

        $photo = $employee->photo;
        if ($request->hasFile('photo')) {
            $this->deleteStoredPhoto($employee->photo);
            $photo = $this->storePhoto($request);
        }

        $dataToUpdate = [
            'employee_type_id' => $validated['employee_type_id'],
            'dni' => $validated['dni'],
            'license' => $validated['license'],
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

        if ($employee->contracts()->where('is_active', true)->exists()) {
            return $this->failDelete('El personal tiene un contrato activo. Desactive primero su contrato para darlo de baja.', 'admin.employees.index');
        }

        $employee->update(['status' => 'Inactivo']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'El personal ha sido dado de baja']);
        }
        return redirect()->back();
    }

    public function destroy(string $id)
    {
        $employee = Employee::withCount(['contracts', 'attendances'])->findOrFail($id);

        if ($employee->contracts_count > 0 || $employee->attendances_count > 0) {
            return response()->json(['message' => 'No se puede eliminar: el personal tiene contratos o asistencias registradas. Dé de baja al personal en su lugar.'], 422);
        }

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

    /**
     * Reglas de validación compartidas por registro y edición de personal.
     * Devuelve los datos validados y normalizados (licencia solo para conductores).
     */
    private function validateEmployee(Request $request, ?Employee $current = null): array
    {
        $request->merge([
            'dni' => trim((string) $request->input('dni')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'license' => strtoupper(trim((string) $request->input('license'))) ?: null,
            'phone' => preg_replace('/\s+/', '', (string) $request->input('phone')) ?: null,
        ]);

        $ignoreId = $current?->id;
        $type = EmployeeType::find($request->input('employee_type_id'));
        $isDriver = $type !== null && strtolower($type->name) === 'conductor';
        $minAge = (int) config('rsu.staff.min_age', 18);

        $rules = [
            'employee_type_id' => ['required', 'exists:employee_types,id'],
            'dni' => ['required', 'digits:8', Rule::unique('employees', 'dni')->ignore($ignoreId)],
            'license' => [
                Rule::requiredIf($isDriver),
                'nullable',
                'regex:/^[A-Z]\d{8}$/',
                Rule::unique('employees', 'license')->ignore($ignoreId),
            ],
            'names' => ['required', 'string', 'max:100', "regex:/^[\pL\s'.\-]+$/u"],
            'last_names' => ['required', 'string', 'max:100', "regex:/^[\pL\s'.\-]+$/u"],
            'birth_date' => ['required', 'date', 'after:1940-01-01', 'before_or_equal:'.now()->subYears($minAge)->toDateString()],
            'phone' => ['nullable', 'regex:/^9\d{8}$/'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('employees', 'email')->ignore($ignoreId)],
            'password' => [$current ? 'nullable' : 'required', 'string', 'min:6', 'max:60'],
            'address' => ['required', 'string', 'min:10', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($current) {
            $rules['status'] = ['required', 'in:Activo,Inactivo'];
        }

        $validated = $request->validate($rules, [
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique' => 'Ya existe personal registrado con ese DNI.',
            'license.required' => 'El personal de tipo Conductor debe registrar su número de licencia.',
            'license.regex' => 'La licencia debe tener una letra seguida de 8 dígitos (ej. Q12345678).',
            'license.unique' => 'Esa licencia ya está registrada en otro personal.',
            'names.regex' => 'Los nombres solo pueden contener letras y espacios.',
            'last_names.regex' => 'Los apellidos solo pueden contener letras y espacios.',
            'birth_date.before_or_equal' => 'El personal debe ser mayor de '.$minAge.' años.',
            'birth_date.after' => 'La fecha de nacimiento no es válida.',
            'phone.regex' => 'El teléfono debe tener 9 dígitos y empezar con 9 (ej. 987654321).',
            'email.unique' => 'Ya existe personal registrado con ese correo.',
            'address.min' => 'La dirección debe tener al menos 10 caracteres.',
            'photo.image' => 'La foto debe ser una imagen válida.',
            'photo.max' => 'La foto no puede pesar más de 2 MB.',
        ]);

        // La licencia solo aplica a conductores.
        if (! $isDriver) {
            $validated['license'] = null;
        }

        // No se puede inactivar a quien tiene un contrato activo: se avisa en lugar de dejar inconsistencias.
        if ($current && ($validated['status'] ?? null) === 'Inactivo' && $current->contracts()->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'status' => 'El personal tiene un contrato activo. Desactive primero su contrato para poder inactivarlo.',
            ]);
        }

        return $validated;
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