<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Models\VehicleType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $vehicles = Vehicle::with(['brand', 'brandModel', 'vehicleType', 'color', 'images'])
                ->orderBy('code')
                ->get()
                ->map(fn (Vehicle $vehicle) => $this->payload($vehicle));

            return response()->json(['data' => $vehicles]);
        }

        return view('admin.vehicles.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.vehicles.create', $this->catalog());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateVehicle($request);
        unset($validated['images']);

        $vehicle = Vehicle::create($validated);
        $this->persistImages($request, $vehicle);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Vehículo registrado',
                'vehicle' => $this->payload($vehicle->load(['brand', 'brandModel', 'vehicleType', 'color', 'images'])),
            ]);
        }

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehículo registrado');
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
        $vehicle = Vehicle::with('images')->findOrFail($id);

        return view('admin.vehicles.edit', array_merge($this->catalog(), compact('vehicle')));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $validated = $this->validateVehicle($request, $vehicle->id);
        unset($validated['images']);
        $vehicle->update($validated);
        $this->persistImages($request, $vehicle);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Vehículo actualizado',
                'vehicle' => $this->payload($vehicle->fresh(['brand', 'brandModel', 'vehicleType', 'color', 'images'])),
            ]);
        }

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehículo actualizado');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $vehicle = Vehicle::with('images')->findOrFail($id);

        foreach ($vehicle->images as $image) {
            $this->deleteStoredImage($image->path);
        }

        $vehicle->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Vehículo eliminado']);
        }

        return redirect()->route('admin.vehicles.index')->with('success', 'Vehículo eliminado');
    }

    public function storeImages(Request $request, Vehicle $vehicle)
    {
        $request->validate($this->imageRules(true));

        $this->persistImages($request, $vehicle);

        return response()->json([
            'message' => 'Imágenes registradas',
            'images' => $this->imagePayload($vehicle->fresh('images')),
        ]);
    }

    public function destroyImage(Vehicle $vehicle, VehicleImage $image)
    {
        abort_unless($image->vehicle_id === $vehicle->id, 404);

        $this->deleteStoredImage($image->path);
        $image->delete();

        return response()->json(['message' => 'Imagen eliminada']);
    }

    private function catalog(): array
    {
        return [
            'brands' => Brand::query()
                        ->has('brandModels')
                        ->orderBy('name')
                        ->get(['id', 'name', 'logo']),
            'models' => BrandModel::query()->orderBy('name')->get(['id', 'name', 'brand_id']),
            'types' => VehicleType::query()->orderBy('name')->get(['id', 'name']),
            'colors' => Color::query()->orderBy('name')->get(['id', 'name', 'hex']),
        ];
    }

    private function validateVehicle(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $minYear = (int) config('rsu.vehicles.min_year', 1990);
        $maxYear = (int) now()->year + 1;

        return $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9\-_]+$/', Rule::unique('vehicles', 'code')->ignore($ignoreId)],
            'name' => 'required|string|max:100',
            'year' => 'required|integer|between:'.$minYear.','.$maxYear,
            'load_capacity' => 'required|integer|min:1|max:999999',
            'fuel_capacity' => 'required|integer|min:1|max:999999',
            'compact_capacity' => 'required|integer|min:0|max:999999',
            'occupant_capacity' => 'required|integer|between:1,10',
            'description' => 'nullable|string|max:500',
            'type_id' => 'required|exists:vehicletypes,id',
            'brand_id' => 'required|exists:brands,id',
            'model_id' => [
                'required',
                Rule::exists('brandmodels', 'id')->where(fn ($query) => $query->where('brand_id', $request->brand_id)),
            ],
            'color_id' => 'required|exists:colors,id',
        ] + $this->imageRules(), [
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe un vehículo con ese código.',
            'year.between' => 'El año debe estar entre '.$minYear.' y '.$maxYear.'.',
            'load_capacity.min' => 'La capacidad de carga debe ser mayor que cero.',
            'fuel_capacity.min' => 'La capacidad de combustible debe ser mayor que cero.',
            'occupant_capacity.between' => 'La capacidad de personas debe estar entre 1 y 10.',
            'model_id.exists' => 'El modelo seleccionado no pertenece a la marca elegida.',
        ]);
    }

    private function payload(Vehicle $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'code' => $vehicle->code,
            'name' => $vehicle->name,
            'year' => $vehicle->year,
            'load_capacity' => $vehicle->load_capacity,
            'fuel_capacity' => $vehicle->fuel_capacity,
            'compact_capacity' => $vehicle->compact_capacity,
            'occupant_capacity' => $vehicle->occupant_capacity,
            'description' => $vehicle->description,
            'brand' => $vehicle->brand?->name,
            'model' => $vehicle->brandModel?->name,
            'type' => $vehicle->vehicleType?->name,
            'color' => $vehicle->color?->name,
            'color_hex' => $vehicle->color?->hex ?: '#64748b',
            'logo' => $this->logoUrl($vehicle->brand?->logo),
            'images' => $this->imagePayload($vehicle),
            'created_at' => optional($vehicle->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($vehicle->updated_at)->format('Y-m-d H:i'),
        ];
    }

    private function logoUrl(?string $logo): string
    {
        if (empty($logo) || preg_match('/^[A-Za-z]:[\\\\\\/]/', $logo)) {
            return asset('images/no-logo.svg');
        }

        if (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://') || str_starts_with($logo, '/')) {
            return $logo;
        }

        return asset($logo);
    }

    private function imageRules(bool $required = false): array
    {
        return [
            'images' => [$required ? 'required' : 'nullable', 'array', 'max:12'],
            'images.*' => ['file', 'max:4096', function (string $attribute, $value, \Closure $fail) {
                $extension = strtolower($value->getClientOriginalExtension() ?: '');

                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                    $fail('Cada imagen debe ser jpg, jpeg, png, webp, gif o svg.');
                }
            }],
        ];
    }

    private function persistImages(Request $request, Vehicle $vehicle): void
    {
        $files = $request->file('images', []);

        if (! is_array($files) || $files === []) {
            return;
        }

        $position = (int) $vehicle->images()->max('position');

        foreach ($files as $file) {
            if (! $file) {
                continue;
            }

            $position++;
            $extension = strtolower($file->getClientOriginalExtension() ?: 'img');
            $stored = $file->storeAs(
                'vehicle_images/'.$vehicle->id,
                Str::uuid().'.'.$extension,
                'public'
            );

            $vehicle->images()->create([
                'path' => Storage::url($stored),
                'position' => $position,
            ]);
        }
    }

    private function imagePayload(Vehicle $vehicle): array
    {
        return $vehicle->images->map(fn (VehicleImage $image) => [
            'id' => $image->id,
            'url' => $this->logoUrl($image->path),
        ])->values()->all();
    }

    private function deleteStoredImage(?string $path): void
    {
        if (empty($path) || ! str_contains($path, '/storage/')) {
            return;
        }

        $relative = ltrim(str_replace('/storage/', '', parse_url($path, PHP_URL_PATH) ?? ''), '/');

        if ($relative !== '') {
            Storage::disk('public')->delete($relative);
        }
    }
}
