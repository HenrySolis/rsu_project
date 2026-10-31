<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use App\Models\Employee;
use App\Models\ScheduleChangeRecord;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use App\Services\ScheduleBulkChangeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleChangeController extends Controller
{
    public function __construct(private ScheduleBulkChangeService $bulkChangeService) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = ScheduleChangeRecord::with(['user', 'changeReason'])
                ->orderByDesc('created_at');

            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->input('start_date'));
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->input('end_date'));
            }
            if ($request->filled('change_type') && $request->input('change_type') !== 'all') {
                $query->where('change_type', $request->input('change_type'));
            }

            $rows = $query->get()->map(fn (ScheduleChangeRecord $record) => [
                'id' => $record->id,
                'change_type' => $record->change_type,
                'created_at' => $record->created_at?->format('d/m/Y H:i'),
                'before_summary' => $record->before_summary,
                'after_summary' => $record->after_summary,
                'performed_by' => $record->user?->name ?? 'Sistema',
                'performed_email' => $record->user?->email ?? '',
            ]);

            return response()->json(['data' => $rows]);
        }

        return view('admin.schedule-changes.index');
    }

    public function create()
    {
        return view('admin.schedule-changes.create', $this->formOptions());
    }

    public function preview(Request $request)
    {
        $validated = $this->validateBulkPayload($request);

        return response()->json([
            'summary' => $this->buildPreviewSummary($validated),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateBulkPayload($request);
        $record = $this->bulkChangeService->apply($validated, $request->user());

        if ($record->affected_count === 0) {
            return response()->json([
                'message' => 'No se encontraron programaciones que coincidan con los criterios del cambio.',
            ], 422);
        }

        return response()->json([
            'message' => 'Cambio masivo aplicado a '.$record->affected_count.' programación(es).',
            'record_id' => $record->id,
        ]);
    }

    public function show(ScheduleChangeRecord $scheduleChange)
    {
        $scheduleChange->load(['user', 'changeReason']);

        return view('admin.schedule-changes.show', compact('scheduleChange'));
    }

    public function destroy(ScheduleChangeRecord $scheduleChange)
    {
        $scheduleChange->delete();

        return response()->json(['message' => 'Registro de cambio eliminado correctamente.']);
    }

    private function formOptions(): array
    {
        return [
            'reasons' => ChangeReason::orderBy('name')->get(['id', 'name']),
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'shifts' => Shift::orderBy('name')->get(['id', 'name', 'start_time', 'end_time']),
            'vehicles' => Vehicle::orderBy('code')->get(['id', 'code', 'name']),
            'employees' => Employee::query()->where('status', 'Activo')->orderBy('last_names')->get(['id', 'names', 'last_names']),
            'changeTypes' => [
                ScheduleChangeRecord::TYPE_SHIFT => 'Cambio de Turno',
                ScheduleChangeRecord::TYPE_DRIVER => 'Cambio de Conductor',
                ScheduleChangeRecord::TYPE_OCCUPANT => 'Cambio de Ocupante',
                ScheduleChangeRecord::TYPE_VEHICLE => 'Cambio de Vehículo',
            ],
        ];
    }

    private function validateBulkPayload(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer', 'exists:zones,id'],
            'change_type' => ['required', Rule::in([
                ScheduleChangeRecord::TYPE_SHIFT,
                ScheduleChangeRecord::TYPE_DRIVER,
                ScheduleChangeRecord::TYPE_OCCUPANT,
                ScheduleChangeRecord::TYPE_VEHICLE,
            ])],
            'change_reason_id' => ['required', 'exists:change_reasons,id'],
            'reason_detail' => ['nullable', 'string', 'max:500'],
            'full_description' => ['required', 'string', 'max:1000'],
            'replace_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'new_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'replace_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'new_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'replace_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'new_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ], [
            'start_date.required' => 'Ingrese la fecha de inicio.',
            'end_date.required' => 'Ingrese la fecha de fin.',
            'change_type.required' => 'Seleccione el tipo de cambio.',
            'change_reason_id.required' => 'Seleccione el motivo predefinido.',
            'full_description.required' => 'La descripción completa del cambio es obligatoria.',
        ], [
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'change_type' => 'tipo de cambio',
            'change_reason_id' => 'motivo predefinido',
            'full_description' => 'descripción completa del cambio',
        ]);

        $type = $validated['change_type'];
        if ($type === ScheduleChangeRecord::TYPE_SHIFT && (empty($validated['replace_shift_id']) || empty($validated['new_shift_id']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'replace_shift_id' => ['Seleccione el turno a reemplazar y el nuevo turno.'],
            ]);
        }
        if (in_array($type, [ScheduleChangeRecord::TYPE_DRIVER, ScheduleChangeRecord::TYPE_OCCUPANT], true)
            && (empty($validated['replace_employee_id']) || empty($validated['new_employee_id']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'replace_employee_id' => ['Seleccione el personal a reemplazar y el nuevo personal.'],
            ]);
        }
        if ($type === ScheduleChangeRecord::TYPE_VEHICLE && (empty($validated['replace_vehicle_id']) || empty($validated['new_vehicle_id']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'replace_vehicle_id' => ['Seleccione el vehículo a reemplazar y el nuevo vehículo.'],
            ]);
        }

        $validated['zone_ids'] = collect($validated['zone_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        return $validated;
    }

    private function buildPreviewSummary(array $payload): array
    {
        $zones = empty($payload['zone_ids'])
            ? 'Todas las zonas'
            : Zone::whereIn('id', $payload['zone_ids'])->pluck('name')->join(', ');

        return [
            'change_type' => $payload['change_type'],
            'period_start' => $payload['start_date'],
            'period_end' => $payload['end_date'],
            'zones' => $zones,
            'full_description' => $payload['full_description'],
        ];
    }
}
