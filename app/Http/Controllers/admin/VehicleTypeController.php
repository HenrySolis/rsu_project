<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\VehicleType;
use Illuminate\Http\Request;

class VehicleTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $types = VehicleType::query()
                ->orderBy('name')
                ->get()
                ->map(fn (VehicleType $type) => $this->payload($type));

            return response()->json(['data' => $types]);
        }

        return view('admin.vehicletypes.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.vehicletypes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:vehicletypes,name',
            'description' => 'nullable|string|max:500',
        ]);

        $type = VehicleType::create($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Tipo registrado',
                'vehicleType' => $this->payload($type),
            ]);
        }

        return redirect()->route('admin.vehicletypes.index')->with('success', 'Tipo registrado');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        return view('admin.vehicletypes.edit', compact('vehicleType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:vehicletypes,name,'.$vehicleType->id,
            'description' => 'nullable|string|max:500',
        ]);

        $vehicleType->update($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Tipo actualizado',
                'vehicleType' => $this->payload($vehicleType->fresh()),
            ]);
        }

        return redirect()->route('admin.vehicletypes.index')->with('success', 'Tipo actualizado');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $vehicleType = VehicleType::findOrFail($id);

        if ($vehicleType->vehicles()->exists()) {
            return $this->failDelete('No se puede eliminar el tipo porque está asignado a uno o más vehículos.', 'admin.vehicletypes.index');
        }

        $vehicleType->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Tipo eliminado']);
        }

        return redirect()->route('admin.vehicletypes.index')->with('success', 'Tipo eliminado');
    }

    private function payload(VehicleType $type): array
    {
        return [
            'id' => $type->id,
            'name' => $type->name,
            'description' => $type->description,
            'created_at' => optional($type->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($type->updated_at)->format('Y-m-d H:i'),
        ];
    }
}
