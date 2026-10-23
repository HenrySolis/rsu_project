<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\HolidayCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    public function __construct(private HolidayCalendar $holidayCalendar) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $year = (int) ($request->input('year') ?: now()->year);
            $query = $this->filteredQuery($request);

            return response()->json([
                'data' => $query->get()->map(fn (Holiday $holiday) => $this->payload($holiday)),
                'stats' => $this->stats($request, $year),
            ]);
        }

        return view('admin.holidays.index', [
            'year' => now()->year,
        ]);
    }

    public function create()
    {
        return view('admin.holidays.create');
    }

    public function store(Request $request)
    {
        $holiday = Holiday::create($this->validateHoliday($request));

        return response()->json([
            'message' => 'Feriado registrado correctamente.',
            'holiday' => $this->payload($holiday),
        ]);
    }

    public function edit(Holiday $holiday)
    {
        return view('admin.holidays.edit', compact('holiday'));
    }

    public function update(Request $request, Holiday $holiday)
    {
        $holiday->update($this->validateHoliday($request, $holiday));

        return response()->json([
            'message' => 'Feriado actualizado correctamente.',
            'holiday' => $this->payload($holiday->fresh()),
        ]);
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return response()->json(['message' => 'Feriado eliminado correctamente.']);
    }

    public function toggleStatus(Holiday $holiday)
    {
        $holiday->update([
            'status' => $holiday->status === 'Activo' ? 'Inactivo' : 'Activo',
        ]);

        return response()->json([
            'message' => $holiday->status === 'Activo'
                ? 'Feriado activado. Se considerará en las programaciones.'
                : 'Feriado desactivado. Ya no se considerará en las programaciones.',
            'holiday' => $this->payload($holiday->fresh()),
        ]);
    }

    public function loadPeru(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $result = $this->holidayCalendar->importPeruHolidays($year);

        $originLabel = ($result['origin'] ?? '') === 'api'
            ? 'API oficial de feriados'
            : 'catálogo de respaldo local';

        return response()->json([
            'message' => "Feriados de Perú {$year} cargados desde {$originLabel}: {$result['total']} fechas ({$result['created']} nuevos, {$result['updated']} actualizados).",
            'result' => $result,
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = Holiday::query()->orderByDesc('holiday_date');

        if ($request->filled('start_date')) {
            $query->whereDate('holiday_date', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('holiday_date', '<=', $request->input('end_date'));
        }

        if ($request->filled('status') && $request->input('status') !== 'Todos') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('year') && ! $request->filled('start_date') && ! $request->filled('end_date')) {
            $year = (int) $request->input('year');
            $query->whereYear('holiday_date', $year);
        }

        return $query;
    }

    private function stats(Request $request, int $year): array
    {
        $base = Holiday::query();
        $yearQuery = (clone $base)->whereYear('holiday_date', $year);
        $today = now()->startOfDay();

        $filtered = $this->filteredQuery($request);

        return [
            'total' => (clone $filtered)->count(),
            'active' => (clone $filtered)->where('status', 'Activo')->count(),
            'upcoming' => (clone $filtered)
                ->where('status', 'Activo')
                ->whereDate('holiday_date', '>=', $today)
                ->count(),
            'year' => $year,
            'year_total' => (clone $yearQuery)->count(),
        ];
    }

    private function validateHoliday(Request $request, ?Holiday $holiday = null): array
    {
        return $request->validate([
            'holiday_date' => [
                'required',
                'date',
                Rule::unique('holidays', 'holiday_date')->ignore($holiday?->id),
            ],
            'description' => ['required', 'string', 'max:200'],
            'status' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ], [
            'holiday_date.required' => 'Seleccione la fecha del feriado.',
            'holiday_date.unique' => 'Ya existe un feriado registrado para esa fecha.',
            'description.required' => 'Ingrese la descripción del feriado.',
            'status.required' => 'Seleccione el estado del feriado.',
            'status.in' => 'El estado seleccionado no es válido.',
        ]);
    }

    private function payload(Holiday $holiday): array
    {
        Carbon::setLocale('es');
        $date = Carbon::parse($holiday->holiday_date)->locale('es');

        return [
            'id' => $holiday->id,
            'holiday_date' => $date->format('d/m/Y'),
            'holiday_date_input' => $date->format('Y-m-d'),
            'description' => $holiday->description,
            'status' => $holiday->status,
            'weekday' => $date->translatedFormat('l'),
            'source' => $holiday->source,
            'created_at' => $holiday->created_at?->format('d/m/Y H:i'),
        ];
    }
}
