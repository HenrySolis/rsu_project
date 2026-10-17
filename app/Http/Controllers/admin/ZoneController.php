<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            return response()->json([
                'data' => Zone::orderBy('name')->get()->map(fn (Zone $z) => $this->payload($z)),
            ]);
        }

        return view('admin.zones.index');
    }

    public function create()
    {
        return view('admin.zones.create', $this->formData());
    }

    public function store(Request $request)
    {
        $zone = Zone::create($this->validateZone($request));

        return response()->json(['message' => 'Zona registrada', 'zone' => $this->payload($zone)]);
    }

    public function edit(string $id)
    {
        return view('admin.zones.edit', ['zone' => Zone::findOrFail($id)] + $this->formData());
    }

    public function update(Request $request, string $id)
    {
        $zone = Zone::findOrFail($id);
        $zone->update($this->validateZone($request, $zone->id));

        return response()->json(['message' => 'Zona actualizada', 'zone' => $this->payload($zone->fresh())]);
    }

    public function destroy(string $id)
    {
        Zone::findOrFail($id)->delete();

        return response()->json(['message' => 'Zona eliminada']);
    }

    /** Perímetro de una zona + el resto de zonas como referencia (para el modal de visualización). */
    public function perimeter(string $id)
    {
        $zone = Zone::findOrFail($id);

        return response()->json([
            'zone' => $this->mapPayload($zone),
            'others' => Zone::where('id', '!=', $zone->id)->get()->map(fn ($z) => $this->mapPayload($z)),
        ]);
    }

    /** Todas las zonas con perímetro (botón "Ver mapa de zonas" y mapa de referencia del formulario). */
    public function map()
    {
        return response()->json(['zones' => Zone::all()->map(fn ($z) => $this->mapPayload($z))]);
    }

    private function formData(): array
    {
        $ubigeo = config('ubigeo');

        return [
            'ubigeo' => $ubigeo,
            'departments' => array_combine(array_keys($ubigeo), array_keys($ubigeo)),
        ];
    }

    private function validateZone(Request $request, ?int $id = null): array
    {
        $ubigeo = config('ubigeo');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('zones', 'name')->ignore($id)],
            'department' => ['required', Rule::in(array_keys($ubigeo))],
            'province' => ['required', 'string', 'max:80'],
            'district' => ['required', 'string', 'max:80'],
            'description' => 'nullable|string|max:500',
            'average_waste' => 'required|numeric|min:0|max:99999999.99',
            'status' => 'required|in:Activo,Inactivo',
            'coordinates' => 'required|json',
        ], [
            'name.unique' => 'Ya existe una zona con ese nombre.',
            'coordinates.required' => 'Trace el perímetro de la zona en el mapa.',
            'coordinates.json' => 'Las coordenadas no son válidas.',
        ]);

        if (! isset($ubigeo[$validated['department']][$validated['province']]) ||
            ! in_array($validated['district'], $ubigeo[$validated['department']][$validated['province']], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'district' => ['La provincia o el distrito no corresponden al departamento seleccionado.'],
            ]);
        }

        $points = json_decode($validated['coordinates'], true);
        $valid = is_array($points) && count($points) >= 3 && collect($points)->every(
            fn ($p) => is_array($p) && count($p) === 2
                && is_numeric($p[0]) && is_numeric($p[1])
                && abs($p[0]) <= 90 && abs($p[1]) <= 180
        );

        if ($valid) {
            [[$minLat, $minLng], [$maxLat, $maxLng]] = config('rsu.zones.bounds');
            $inside = collect($points)->every(fn ($p) => $p[0] >= $minLat && $p[0] <= $maxLat && $p[1] >= $minLng && $p[1] <= $maxLng);

            if (! $inside) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'coordinates' => ['El perímetro debe estar dentro del área de trabajo (provincia de Chiclayo).'],
                ]);
            }
        }

        if (! $valid) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'coordinates' => ['El perímetro debe tener al menos 3 coordenadas válidas.'],
            ]);
        }

        $validated['coordinates'] = array_map(fn ($p) => [round((float) $p[0], 7), round((float) $p[1], 7)], $points);

        return $validated;
    }

    private function mapPayload(Zone $z): array
    {
        return ['id' => $z->id, 'name' => $z->name, 'status' => $z->status, 'coordinates' => $z->coordinates ?? []];
    }

    private function payload(Zone $z): array
    {
        return [
            'id' => $z->id,
            'name' => $z->name,
            'department' => $z->department,
            'province' => $z->province,
            'district' => $z->district,
            'description' => $z->description ?: '-',
            'coordinates' => count($z->coordinates ?? []),
            'status' => $z->status,
            'average_waste' => number_format((float) $z->average_waste, 2) . ' kg',
            'created_at' => $z->created_at->format('d/m/Y H:i'),
        ];
    }
}
