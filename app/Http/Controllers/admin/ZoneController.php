<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\UbigeoDepartment;
use App\Models\UbigeoDistrict;
use App\Models\UbigeoProvince;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $zones = Zone::orderBy('name')->get()->map(fn (Zone $zone) => $this->payload($zone));

            return response()->json(['data' => $zones]);
        }

        return view('admin.zones.index');
    }

    public function mapOverview()
    {
        $defaultDistrict = $this->resolveDefaultDistrict();

        $districtCode = $defaultDistrict?->code ?? config('zones.default_district_code', '140105');

        return view('admin.zones.map-overview', [
            'zones' => Zone::with('ubigeoDistrict')->orderBy('name')->get()->map(fn (Zone $zone) => $this->payload($zone)),
            'departments' => UbigeoDepartment::orderBy('name')->get(['id', 'name']),
            'defaultDepartmentId' => $defaultDistrict?->department_id,
            'defaultProvinceId' => $defaultDistrict?->province_id,
            'defaultDistrictId' => $defaultDistrict?->id,
            'defaultDistrictCode' => $districtCode,
            'districtBoundaries' => config('zones.district_boundaries', []),
            'defaultMapView' => config('zones.default_map_view', [
                'latitude' => -6.7535,
                'longitude' => -79.8435,
                'zoom' => 14,
            ]),
        ]);
    }

    public function create()
    {
        $referenceZones = Zone::all(['id', 'name', 'status', 'coordinates']);
        $departments = UbigeoDepartment::orderBy('name')->get(['id', 'name', 'code']);
        $defaultDistrict = $this->resolveDefaultDistrict();

        $departmentId = $defaultDistrict?->department_id;
        $provinceId = $defaultDistrict?->province_id;
        $districtId = $defaultDistrict?->id;
        $provinces = $departmentId
            ? UbigeoProvince::where('department_id', $departmentId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();
        $districts = $provinceId
            ? UbigeoDistrict::where('province_id', $provinceId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        return view('admin.zones.create', compact(
            'referenceZones',
            'departments',
            'provinces',
            'districts',
            'departmentId',
            'provinceId',
            'districtId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateZone($request);
        $zone = Zone::create($validated);

        return response()->json([
            'message' => 'Zona registrada correctamente.',
            'zone' => $this->payload($zone),
        ]);
    }

    public function show(Zone $zone, Request $request)
    {
        $referenceZones = Zone::whereKeyNot($zone->id)
            ->get(['id', 'name', 'status', 'coordinates'])
            ->map(fn (Zone $reference) => $this->payload($reference));

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'zone' => $this->payload($zone),
                'reference_zones' => $referenceZones,
            ]);
        }

        return view('admin.zones.show', compact('zone', 'referenceZones'));
    }

    public function edit(Zone $zone)
    {
        $zone->load('ubigeoDistrict.province');
        $referenceZones = Zone::whereKeyNot($zone->id)
            ->get(['id', 'name', 'status', 'coordinates']);
        $departments = UbigeoDepartment::orderBy('name')->get(['id', 'name', 'code']);
        $departmentId = $zone->ubigeoDistrict?->department_id;
        $provinceId = $zone->ubigeoDistrict?->province_id;
        $districtId = $zone->ubigeo_district_id;
        $provinces = $departmentId
            ? UbigeoProvince::where('department_id', $departmentId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();
        $districts = $provinceId
            ? UbigeoDistrict::where('province_id', $provinceId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        return view('admin.zones.edit', compact(
            'zone',
            'referenceZones',
            'departments',
            'provinces',
            'districts',
            'departmentId',
            'provinceId',
            'districtId'
        ));
    }

    public function update(Request $request, Zone $zone)
    {
        $zone->update($this->validateZone($request, $zone));

        return response()->json([
            'message' => 'Zona actualizada correctamente.',
            'zone' => $this->payload($zone->fresh()),
        ]);
    }

    public function destroy(Zone $zone)
    {
        $zone->delete();

        return response()->json(['message' => 'Zona eliminada correctamente.']);
    }

    private function resolveDefaultDistrict(): ?UbigeoDistrict
    {
        return UbigeoDistrict::query()
            ->with('province.department')
            ->where('code', config('zones.default_district_code', '140105'))
            ->first();
    }

    private function validateZone(Request $request, ?Zone $zone = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('zones', 'name')->ignore($zone?->id)],
            'department_id' => ['required', 'integer', 'exists:ubigeo_departments,id'],
            'province_id' => ['required', 'integer', 'exists:ubigeo_provinces,id'],
            'district_id' => ['required', 'integer', 'exists:ubigeo_districts,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'average_waste' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', Rule::in(['Activo', 'Inactivo'])],
            'coordinates' => ['required', 'array', 'min:3'],
            'coordinates.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'coordinates.*.longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'name.required' => 'Ingrese el nombre de la zona.',
            'name.unique' => 'Ya existe una zona con ese nombre.',
            'department_id.required' => 'Seleccione el departamento.',
            'department_id.exists' => 'El departamento seleccionado no es válido.',
            'province_id.required' => 'Seleccione la provincia.',
            'province_id.exists' => 'La provincia seleccionada no es válida.',
            'district_id.required' => 'Seleccione el distrito.',
            'district_id.exists' => 'El distrito seleccionado no es válido.',
            'average_waste.required' => 'Ingrese el promedio de residuos generados.',
            'average_waste.numeric' => 'El promedio de residuos debe ser numérico.',
            'average_waste.min' => 'El promedio de residuos no puede ser negativo.',
            'status.required' => 'Seleccione el estado de la zona.',
            'status.in' => 'El estado seleccionado no es válido.',
            'coordinates.required' => 'Dibuje o ingrese el perímetro de la zona.',
            'coordinates.min' => 'El perímetro debe tener al menos 3 coordenadas.',
            'coordinates.*.latitude.required' => 'Complete la latitud de cada coordenada.',
            'coordinates.*.latitude.between' => 'La latitud debe estar entre -90 y 90.',
            'coordinates.*.longitude.required' => 'Complete la longitud de cada coordenada.',
            'coordinates.*.longitude.between' => 'La longitud debe estar entre -180 y 180.',
        ]);

        $province = UbigeoProvince::findOrFail($validated['province_id']);
        $district = UbigeoDistrict::with('province.department')->findOrFail($validated['district_id']);

        if ((int) $province->department_id !== (int) $validated['department_id'] || (int) $district->province_id !== (int) $province->id) {
            throw ValidationException::withMessages([
                'district_id' => ['Seleccione una provincia y un distrito que pertenezcan al departamento indicado.'],
            ]);
        }

        $validated['department'] = $district->province->department->name;
        $validated['province'] = $district->province->name;
        $validated['district'] = $district->name;
        $validated['ubigeo_district_id'] = $district->id;
        unset($validated['department_id'], $validated['province_id'], $validated['district_id']);

        $validated['coordinates'] = $this->normalizeCoordinates($validated['coordinates']);

        return $validated;
    }

    private function normalizeCoordinates(array $coordinates): array
    {
        $normalized = array_values(array_map(fn (array $coordinate) => [
            'latitude' => (float) $coordinate['latitude'],
            'longitude' => (float) $coordinate['longitude'],
        ], $coordinates));

        $distinct = collect($normalized)
            ->map(fn (array $point) => $point['latitude'].','.$point['longitude'])
            ->unique();

        if ($distinct->count() < 3) {
            throw ValidationException::withMessages([
                'coordinates' => ['El perímetro necesita al menos 3 coordenadas distintas.'],
            ]);
        }

        $area = 0.0;
        $pointCount = count($normalized);
        for ($index = 0; $index < $pointCount; $index++) {
            $next = ($index + 1) % $pointCount;
            $area += $normalized[$index]['longitude'] * $normalized[$next]['latitude'];
            $area -= $normalized[$next]['longitude'] * $normalized[$index]['latitude'];
        }

        if (abs($area) < 0.000000001) {
            throw ValidationException::withMessages([
                'coordinates' => ['Las coordenadas deben formar un perímetro con área.'],
            ]);
        }

        return $normalized;
    }

    private function payload(Zone $zone): array
    {
        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'department' => $zone->department,
            'province' => $zone->province,
            'district' => $zone->district,
            'ubigeo_district_id' => $zone->ubigeo_district_id,
            'district_code' => $zone->ubigeoDistrict?->code,
            'description' => $zone->description,
            'average_waste' => (float) $zone->average_waste,
            'status' => $zone->status,
            'coordinates' => $zone->coordinates,
            'coordinate_count' => count($zone->coordinates ?? []),
            'created_at' => $zone->created_at?->format('d/m/Y H:i'),
        ];
    }
}
