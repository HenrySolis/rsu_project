<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $brands = Brand::query()
                ->orderBy('name')
                ->get()
                ->map(fn (Brand $brand) => $this->brandPayload($brand));

            return response()->json(['data' => $brands]);
        }

        return view('admin.brands.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.brands.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'description' => 'nullable|string|max:500',
            'logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg|max:2048',
        ]);

        $logo = $this->storeLogo($request);

        $brand = Brand::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'logo' => $logo,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Marca registrada',
                'brand' => $this->brandPayload($brand),
            ]);
        }

        return redirect()->route('admin.brands.index')->with('success', 'Marca registrada');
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
        $brand = Brand::findOrFail($id);

        return view('admin.brands.edit', compact('brand'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $brand = Brand::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name,'.$brand->id,
            'description' => 'nullable|string|max:500',
            'logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg|max:2048',
        ]);

        $logo = $brand->logo;

        if ($request->hasFile('logo')) {
            $this->deleteStoredLogo($brand->logo);
            $logo = $this->storeLogo($request);
        }

        $brand->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'logo' => $logo,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Marca actualizada',
                'brand' => $this->brandPayload($brand->fresh()),
            ]);
        }

        return redirect()->route('admin.brands.index')->with('success', 'Marca actualizada');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $brand = Brand::withCount(['brandModels', 'vehicles'])->findOrFail($id);

        if ($brand->vehicles_count > 0) {
            return $this->failDelete('No se puede eliminar la marca porque tiene vehículos asignados.', 'admin.brands.index');
        }

        if ($brand->brand_models_count > 0) {
            return $this->failDelete('No se puede eliminar la marca porque tiene modelos registrados. Elimine primero sus modelos.', 'admin.brands.index');
        }

        $this->deleteStoredLogo($brand->logo);
        $brand->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Marca eliminada']);
        }

        return redirect()->route('admin.brands.index')->with('success', 'Marca eliminada');
    }

    private function storeLogo(Request $request): string
    {
        if (! $request->hasFile('logo')) {
            return '';
        }

        $image = $request->file('logo')->store('brand_logo', 'public');

        return Storage::url($image);
    }

    private function deleteStoredLogo(?string $logo): void
    {
        if (empty($logo) || ! str_contains($logo, '/storage/')) {
            return;
        }

        $path = ltrim(str_replace('/storage/', '', parse_url($logo, PHP_URL_PATH) ?? ''), '/');

        if ($path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    private function brandPayload(Brand $brand): array
    {
        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'description' => $brand->description,
            'logo' => $this->logoUrl($brand->logo),
            'created_at' => optional($brand->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($brand->updated_at)->format('Y-m-d H:i'),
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
