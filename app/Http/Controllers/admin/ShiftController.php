<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $shifts = Shift::orderBy('name')->get()->map(fn (Shift $shift) => $this->payload($shift));

            return response()->json(['data' => $shifts]);
        }

        return view('admin.shifts.index');
    }

    public function create()
    {
        return view('admin.shifts.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateShift($request);
        $shift = Shift::create($validated);

        return response()->json([
            'message' => 'Turno registrado correctamente.',
            'shift' => $this->payload($shift),
        ]);
    }

    public function edit(Shift $shift)
    {
        return view('admin.shifts.edit', compact('shift'));
    }

    public function update(Request $request, Shift $shift)
    {
        $shift->update($this->validateShift($request, $shift));

        return response()->json([
            'message' => 'Turno actualizado correctamente.',
            'shift' => $this->payload($shift->fresh()),
        ]);
    }

    public function destroy(Shift $shift)
    {
        $shift->delete();

        return response()->json(['message' => 'Turno eliminado correctamente.']);
    }

    private function validateShift(Request $request, ?Shift $shift = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('shifts', 'name')->ignore($shift?->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Ingrese el nombre del turno.',
            'name.unique' => 'Ya existe un turno con ese nombre.',
            'start_time.required' => 'Ingrese la hora de inicio.',
            'start_time.date_format' => 'La hora de inicio debe usar el formato de 24 horas.',
            'end_time.required' => 'Ingrese la hora de término.',
            'end_time.date_format' => 'La hora de término debe usar el formato de 24 horas.',
            'end_time.different' => 'La hora de término debe ser distinta a la hora de inicio.',
        ]);
    }

    private function payload(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'name' => $shift->name,
            'description' => $shift->description,
            'start_time' => substr($shift->start_time, 0, 5),
            'end_time' => substr($shift->end_time, 0, 5),
            'created_at' => $shift->created_at?->format('d/m/Y H:i'),
            'updated_at' => $shift->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
