<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandModel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandModelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $brandModels = BrandModel::with('brand')
                ->orderBy('name')
                ->get()
                ->map(fn (BrandModel $brandModel) => $this->payload($brandModel));

            return response()->json(['data' => $brandModels]);
        }

        return view('admin.brandmodels.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $brands = $this->brandOptions();

        return view('admin.brandmodels.create', compact('brands'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('brandmodels', 'name')->where(fn ($query) => $query->where('brand_id', $request->brand_id)),
            ],
            'description' => 'nullable|string|max:500',
        ], [
            'name.unique' => 'Ya existe un modelo con ese nombre en la marca seleccionada.',
        ]);

        $brandModel = BrandModel::create($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Modelo registrado',
                'brandModel' => $this->payload($brandModel->load('brand')),
            ]);
        }

        return redirect()->route('admin.brandmodels.index')->with('success', 'Modelo registrado');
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
        $brandModel = BrandModel::findOrFail($id);
        $brands = $this->brandOptions();

        return view('admin.brandmodels.edit', compact('brandModel', 'brands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $brandModel = BrandModel::findOrFail($id);

        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('brandmodels', 'name')
                    ->where(fn ($query) => $query->where('brand_id', $request->brand_id))
                    ->ignore($brandModel->id),
            ],
            'description' => 'nullable|string|max:500',
        ], [
            'name.unique' => 'Ya existe un modelo con ese nombre en la marca seleccionada.',
        ]);

        if ((int) $validated['brand_id'] !== $brandModel->brand_id && $brandModel->vehicles()->exists()) {
            return $this->failDelete('No se puede cambiar la marca de un modelo que ya está asignado a vehículos.', 'admin.brandmodels.index');
        }

        $brandModel->update($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Modelo actualizado',
                'brandModel' => $this->payload($brandModel->fresh('brand')),
            ]);
        }

        return redirect()->route('admin.brandmodels.index')->with('success', 'Modelo actualizado');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $brandModel = BrandModel::findOrFail($id);

        if ($brandModel->vehicles()->exists()) {
            return $this->failDelete('No se puede eliminar el modelo porque está asignado a uno o más vehículos.', 'admin.brandmodels.index');
        }

        $brandModel->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Modelo eliminado']);
        }

        return redirect()->route('admin.brandmodels.index')->with('success', 'Modelo eliminado');
    }

    private function brandOptions()
    {
        return Brand::query()->orderBy('name')->get(['id', 'name', 'logo']);
    }

    private function payload(BrandModel $brandModel): array
    {
        $logo = $brandModel->brand?->logo;

        return [
            'id' => $brandModel->id,
            'name' => $brandModel->name,
            'description' => $brandModel->description,
            'brand' => $brandModel->brand?->name,
            'logo' => $this->logoUrl($logo),
            'created_at' => optional($brandModel->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($brandModel->updated_at)->format('Y-m-d H:i'),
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
}
