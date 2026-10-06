<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ColorController extends Controller
{
    public function index()
    {
        if (request()->ajax()) {
            $colors = Color::query()
                ->withCount('vehicles')
                ->orderBy('name')
                ->get()
                ->map(fn (Color $color) => $this->payload($color));

            return response()->json(['data' => $colors]);
        }

        return view('admin.colors.index');
    }

    public function create()
    {
        return view('admin.colors.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:colors,name',
            'hex' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $color = Color::create($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Color registrado',
                'color' => $this->payload($color),
            ]);
        }

        return redirect()->route('admin.colors.index')->with('success', 'Color registrado');
    }

    public function edit(string $id)
    {
        $color = Color::findOrFail($id);

        return view('admin.colors.edit', compact('color'));
    }

    public function update(Request $request, string $id)
    {
        $color = Color::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('colors', 'name')->ignore($color->id),
            ],
            'hex' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $color->update($validated);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Color actualizado',
                'color' => $this->payload($color->fresh()->loadCount('vehicles')),
            ]);
        }

        return redirect()->route('admin.colors.index')->with('success', 'Color actualizado');
    }

    public function destroy(string $id)
    {
        $color = Color::findOrFail($id);

        if ($color->vehicles()->exists()) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'message' => 'No se puede eliminar: hay vehículos que usan este color.',
                ], 422);
            }

            return back()->withErrors(['color' => 'No se puede eliminar: hay vehículos que usan este color.']);
        }

        $color->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['message' => 'Color eliminado']);
        }

        return redirect()->route('admin.colors.index')->with('success', 'Color eliminado');
    }

    private function payload(Color $color): array
    {
        return [
            'id' => $color->id,
            'name' => $color->name,
            'hex' => $color->hex,
            'vehicles_count' => $color->vehicles_count ?? $color->vehicles()->count(),
            'created_at' => optional($color->created_at)->format('Y-m-d H:i'),
            'updated_at' => optional($color->updated_at)->format('Y-m-d H:i'),
        ];
    }
}
