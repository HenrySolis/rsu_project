<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            return response()->json([
                'data' => Shift::orderBy('start_time')->get()->map(fn (Shift $s) => $this->payload($s)),
            ]);
        }

        return view('admin.shifts.index');
    }

    public function create()
    {
        return view('admin.shifts.create');
    }

    public function store(Request $request)
    {
        $shift = Shift::create($this->validateShift($request));

        return response()->json(['message' => 'Turno registrado', 'shift' => $this->payload($shift)]);
    }

    public function edit(string $id)
    {
        return view('admin.shifts.edit', ['shift' => Shift::findOrFail($id)]);
    }

    public function update(Request $request, string $id)
    {
        $shift = Shift::findOrFail($id);
        $shift->update($this->validateShift($request, $shift->id));

        return response()->json(['message' => 'Turno actualizado', 'shift' => $this->payload($shift->fresh())]);
    }

    public function destroy(string $id)
    {
        Shift::findOrFail($id)->delete();

        return response()->json(['message' => 'Turno eliminado']);
    }

    private function validateShift(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('shifts', 'name')->ignore($id)],
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|different:start_time',
            'description' => 'nullable|string|max:500',
        ], [
            'name.unique' => 'Ya existe un turno con ese nombre.',
            'end_time.different' => 'La hora de término debe ser distinta a la hora de inicio.',
            'start_time.date_format' => 'La hora de inicio no es válida.',
            'end_time.date_format' => 'La hora de término no es válida.',
        ]);
    }

    private function payload(Shift $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'description' => $s->description ?: '-',
            'start_time' => substr($s->start_time, 0, 5),
            'end_time' => substr($s->end_time, 0, 5),
            'created_at' => $s->created_at->format('d/m/Y H:i'),
            'updated_at' => $s->updated_at->format('d/m/Y H:i'),
        ];
    }
}
