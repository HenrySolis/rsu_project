<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $maintenances = Maintenance::withCount('schedules')
            ->orderByDesc('start_date')
            ->get();

        if ($request->ajax()) {
            return response()->json([
                'data' => $maintenances->map(function ($m) {
                    return [
                        'id'              => $m->id,
                        'name'            => $m->name,
                        'start_date'      => $m->start_date->format('Y-m-d'),
                        'start_date_fmt'  => $m->start_date->format('d/m/Y'),
                        'end_date'        => $m->end_date->format('Y-m-d'),
                        'end_date_fmt'    => $m->end_date->format('d/m/Y'),
                        'schedules_count' => $m->schedules_count,
                        'schedules_url'   => route('admin.maintenances.schedules.index', $m->id),
                    ];
                }),
            ]);
        }

        return view('admin.maintenances.index', compact('maintenances'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:120',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ], [
            'name.required'             => 'El nombre del mantenimiento es obligatorio.',
            'start_date.required'       => 'La fecha de inicio es obligatoria.',
            'start_date.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'end_date.required'         => 'La fecha de fin es obligatoria.',
            'end_date.after_or_equal'   => 'La fecha de fin no puede ser menor a la fecha de inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($this->hasDateOverlap($request->start_date, $request->end_date)) {
            return response()->json([
                'message' => 'Las fechas ingresadas se solapan con otro mantenimiento ya programado.',
            ], 422);
        }

        $maintenance = Maintenance::create($validator->validated());

        return response()->json([
            'message' => 'Mantenimiento registrado correctamente.',
            'data'    => $maintenance,
        ]);
    }

    public function update(Request $request, Maintenance $maintenance)
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:120',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ], [
            'end_date.after_or_equal' => 'La fecha de fin no puede ser menor a la fecha de inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($this->hasDateOverlap($request->start_date, $request->end_date, $maintenance->id)) {
            return response()->json([
                'message' => 'Las fechas ingresadas se solapan con otro mantenimiento ya programado.',
            ], 422);
        }

        $maintenance->update($validator->validated());

        return response()->json([
            'message' => 'Mantenimiento actualizado correctamente.',
            'data'    => $maintenance,
        ]);
    }

    public function destroy(Maintenance $maintenance)
    {
        // Validación de eliminación: impedir borrar si tiene horarios o días ya realizados
        if ($maintenance->schedules()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar este mantenimiento porque tiene horarios asociados. Elimine primero sus horarios.',
            ], 422);
        }

        $maintenance->delete();

        return response()->json([
            'message' => 'Mantenimiento eliminado correctamente.',
        ]);
    }

    private function hasDateOverlap(string $startDate, string $endDate, ?int $ignoreId = null): bool
    {
        return Maintenance::when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->exists();
    }
}