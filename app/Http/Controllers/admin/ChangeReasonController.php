<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChangeReasonController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $rows = ChangeReason::query()
                ->orderBy('name')
                ->get()
                ->map(fn (ChangeReason $reason) => [
                    'id' => $reason->id,
                    'name' => $reason->name,
                    'description' => $reason->description ?? '—',
                    'created_at' => $reason->created_at?->format('d/m/Y H:i'),
                    'updated_at' => $reason->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $rows]);
        }

        return view('admin.change-reasons.index');
    }

    public function create()
    {
        return view('admin.change-reasons.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateReason($request);

        ChangeReason::create($validated);

        return response()->json(['message' => 'Motivo registrado correctamente.']);
    }

    public function edit(ChangeReason $changeReason)
    {
        return view('admin.change-reasons.edit', compact('changeReason'));
    }

    public function update(Request $request, ChangeReason $changeReason)
    {
        $validated = $this->validateReason($request, $changeReason);
        $changeReason->update($validated);

        return response()->json(['message' => 'Motivo actualizado correctamente.']);
    }

    public function destroy(ChangeReason $changeReason)
    {
        if ($changeReason->changeRecords()->exists()) {
            return response()->json(['message' => 'No puede eliminar un motivo usado en cambios registrados.'], 422);
        }

        $changeReason->delete();

        return response()->json(['message' => 'Motivo eliminado correctamente.']);
    }

    private function validateReason(Request $request, ?ChangeReason $changeReason = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('change_reasons', 'name')->ignore($changeReason?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Ingrese el nombre del motivo.',
            'name.unique' => 'Ya existe un motivo con ese nombre.',
        ], [
            'name' => 'nombre',
            'description' => 'descripción',
        ]);
    }
}
