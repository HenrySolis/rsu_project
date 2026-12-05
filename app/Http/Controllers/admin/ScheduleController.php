<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleChangeLog;
use App\Models\ScheduleChangeRecord;
use App\Models\Shift;
use App\Models\StaffGroup;
use App\Models\Vehicle;
use App\Models\Zone;
use App\Services\ScheduleAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    private const WEEKDAY_FORM_LABELS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public function __construct(private ScheduleAvailabilityService $availabilityService) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Schedule::with(['shift', 'zone', 'vehicle', 'driver', 'helpers'])
                ->orderByDesc('schedule_date')
                ->orderByDesc('id');

            if ($request->filled('start_date')) {
                $query->whereDate('schedule_date', '>=', $request->input('start_date'));
            }
            if ($request->filled('end_date')) {
                $query->whereDate('schedule_date', '<=', $request->input('end_date'));
            }
            if ($request->filled('zone_id') && $request->input('zone_id') !== 'all') {
                $query->where('zone_id', (int) $request->input('zone_id'));
            }
            if ($request->filled('shift_id') && $request->input('shift_id') !== 'all') {
                $query->where('shift_id', (int) $request->input('shift_id'));
            }

            $rows = $query->get()->map(fn (Schedule $schedule) => $this->payload($schedule));

            return response()->json(['data' => $rows]);
        }

        return view('admin.schedules.index', [
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'shifts' => Shift::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.schedules.create', $this->formViewData());
    }

    public function store(Request $request)
    {
        $validated = $this->validateSchedulePayload($request);
        $availability = $this->availabilityService->validate($validated);

        if (! $availability['ok']) {
            return response()->json([
                'message' => 'Debe corregir las inconsistencias antes de guardar.',
                'availability' => $availability,
            ], 422);
        }

        $batchUuid = (string) Str::uuid();
        $created = DB::transaction(function () use ($validated, $availability, $batchUuid, $request) {
            $records = [];

            foreach ($availability['target_dates'] as $dateString) {
                $schedule = Schedule::create([
                    'batch_uuid' => $batchUuid,
                    'schedule_date' => $dateString,
                    'status' => Schedule::STATUS_PROGRAMADO,
                    'staff_group_id' => $validated['staff_group_id'],
                    'shift_id' => $validated['shift_id'],
                    'zone_id' => $validated['zone_id'],
                    'vehicle_id' => $validated['vehicle_id'],
                    'driver_employee_id' => $validated['driver_employee_id'],
                    'weekdays_snapshot' => $validated['weekdays'],
                    'observations' => $validated['observations'] ?? null,
                ]);

                $schedule->helpers()->sync($validated['helper_ids']);
                $this->logChange($schedule, 'created', 'Programación creada.', $request->user()?->id, $validated['helper_ids']);

                $records[] = $schedule;
            }

            return $records;
        });

        return response()->json([
            'message' => count($created).' programación(es) registrada(s) correctamente.',
            'batch_uuid' => $batchUuid,
            'count' => count($created),
        ]);
    }

    public function edit(Schedule $schedule)
    {
        if ($schedule->status === Schedule::STATUS_FINALIZADO) {
            abort(403, 'La programación finalizada no puede editarse.');
        }

        $schedule->load(['helpers', 'shift', 'zone', 'vehicle', 'driver.employeeType', 'helpers.employeeType', 'staffGroup']);

        return view('admin.schedules.edit', $this->formViewData($schedule));
    }

    public function update(Request $request, Schedule $schedule)
    {
        if ($schedule->status === Schedule::STATUS_FINALIZADO) {
            return response()->json(['message' => 'La programación finalizada no puede editarse.'], 422);
        }
        if ($schedule->trip()->exists()) {
            return response()->json(['message' => 'La programación no puede editarse porque ya tiene un recorrido registrado.'], 422);
        }

        $validated = $this->validateSchedulePayload($request, $schedule);
        $validated['start_date'] = $schedule->schedule_date->toDateString();
        $validated['end_date'] = $schedule->schedule_date->toDateString();
        $validated['exclude_schedule_ids'] = [$schedule->id];

        $availability = $this->availabilityService->validate($validated);
        if (! $availability['ok']) {
            return response()->json([
                'message' => 'Debe corregir las inconsistencias antes de guardar.',
                'availability' => $availability,
            ], 422);
        }

        DB::transaction(function () use ($schedule, $validated, $request) {
            $schedule->update([
                'staff_group_id' => $validated['staff_group_id'],
                'shift_id' => $validated['shift_id'],
                'zone_id' => $validated['zone_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'driver_employee_id' => $validated['driver_employee_id'],
                'weekdays_snapshot' => $validated['weekdays'],
                'observations' => $validated['observations'] ?? null,
            ]);
            $schedule->helpers()->sync($validated['helper_ids']);
            $this->logChange($schedule, 'updated', 'Programación actualizada.', $request->user()?->id, $validated['helper_ids']);
        });

        return response()->json([
            'message' => 'Programación actualizada correctamente.',
            'schedule' => $this->payload($schedule->fresh(['shift', 'zone', 'vehicle', 'driver', 'helpers'])),
        ]);
    }

    public function destroy(Schedule $schedule)
    {
        if ($schedule->status === Schedule::STATUS_FINALIZADO) {
            return response()->json(['message' => 'No puede eliminar una programación finalizada.'], 422);
        }
        if ($schedule->trip()->exists()) {
            return response()->json(['message' => 'No puede eliminar una programación con un recorrido registrado.'], 422);
        }

        $schedule->delete();

        return response()->json(['message' => 'Programación eliminada correctamente.']);
    }

    public function validateAvailability(Request $request)
    {
        $validated = $this->validateSchedulePayload($request, $request->filled('schedule_id') ? Schedule::find($request->input('schedule_id')) : null);

        if ($request->filled('schedule_id')) {
            $validated['start_date'] = $validated['start_date'] ?? $request->input('start_date');
            $validated['end_date'] = $validated['end_date'] ?? $request->input('end_date');
            $validated['exclude_schedule_ids'] = [(int) $request->input('schedule_id')];
        }

        $result = $this->availabilityService->validate($validated);

        return response()->json($result);
    }

    public function finalize(Schedule $schedule)
    {
        if ($schedule->status !== Schedule::STATUS_PROGRAMADO) {
            return response()->json(['message' => 'Solo se pueden finalizar programaciones en estado Programado.'], 422);
        }
        if ($schedule->trip()->where('status', 'in_progress')->exists()) {
            return response()->json(['message' => 'No puede finalizar una programación con un recorrido en curso.'], 422);
        }

        $schedule->update(['status' => Schedule::STATUS_FINALIZADO]);
        $this->logChange($schedule, 'finalized', 'Programación finalizada.', auth()->id());

        return response()->json([
            'message' => 'Programación finalizada correctamente.',
            'schedule' => $this->payload($schedule->fresh(['shift', 'zone', 'vehicle', 'driver', 'helpers'])),
        ]);
    }

    public function history(Schedule $schedule)
    {
        $logModels = $schedule->changeLogs()
            ->with('user:id,name')
            ->get();

        $loggedRecordIds = $logModels
            ->map(fn (ScheduleChangeLog $log) => (int) ($log->snapshot['change_record_id'] ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->values()
            ->all();

        $entries = $logModels->map(fn (ScheduleChangeLog $log) => [
            'action' => $log->action,
            'description' => $log->description,
            'user' => $log->user?->name ?? 'Sistema',
            'created_at' => $log->created_at?->format('d/m/Y H:i'),
            '_ts' => $log->created_at?->timestamp ?? 0,
            '_id' => $log->id,
        ]);

        if ($schedule->schedule_date) {
            $legacyRecords = ScheduleChangeRecord::query()
                ->with('user:id,name')
                ->whereDate('applied_start_date', '<=', $schedule->schedule_date)
                ->whereDate('applied_end_date', '>=', $schedule->schedule_date)
                ->when($loggedRecordIds !== [], fn ($q) => $q->whereNotIn('id', $loggedRecordIds))
                ->get()
                ->filter(fn (ScheduleChangeRecord $record) => in_array(
                    (int) $schedule->id,
                    array_map('intval', $record->affected_schedule_ids ?? []),
                    true
                ))
                ->map(function (ScheduleChangeRecord $record) {
                    $desc = "Cambio de {$record->change_type}: ".($record->before_summary ?? '—').' → '.($record->after_summary ?? '—');
                    if ($record->full_description) {
                        $desc .= " ({$record->full_description})";
                    }

                    return [
                        'action' => 'bulk_changed',
                        'description' => $desc.'.',
                        'user' => $record->user?->name ?? 'Sistema',
                        'created_at' => $record->created_at?->format('d/m/Y H:i'),
                        '_ts' => $record->created_at?->timestamp ?? 0,
                        '_id' => $record->id,
                    ];
                });

            $entries = $entries->concat($legacyRecords);
        }

        $logs = $entries
            ->sortByDesc(fn (array $item) => sprintf('%012d-%010d', $item['_ts'], $item['_id']))
            ->map(fn (array $item) => [
                'action' => $item['action'],
                'description' => $item['description'],
                'user' => $item['user'],
                'created_at' => $item['created_at'],
            ])
            ->values();

        return response()->json(['data' => $logs]);
    }

    public function show(Schedule $schedule)
    {
        $schedule->load(['shift', 'zone', 'vehicle', 'driver', 'helpers', 'staffGroup', 'changeLogs.user']);

        return view('admin.schedules.show', compact('schedule'));
    }

    public function searchStaffGroups(Request $request)
    {
        $term = trim((string) $request->input('q', ''));

        $groups = StaffGroup::query()
            ->with(['shift:id,name', 'zone:id,name'])
            ->where('status', 'Activo')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($builder) use ($term) {
                    $builder->where('name', 'like', '%'.$term.'%')
                        ->orWhereHas('zone', fn ($zone) => $zone->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('shift', fn ($shift) => $shift->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (StaffGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'zone' => $group->zone?->name,
                'shift' => $group->shift?->name,
                'label' => trim($group->name.' · '.($group->zone?->name ?? '').' · '.($group->shift?->name ?? '')),
            ]);

        return response()->json(['data' => $groups]);
    }

    public function staffGroupTemplate(StaffGroup $staffGroup)
    {
        $staffGroup->load(['shift', 'zone', 'vehicle', 'driver.employeeType', 'helpers.employeeType']);

        return response()->json([
            'group' => [
                'id' => $staffGroup->id,
                'name' => $staffGroup->name,
                'shift_id' => $staffGroup->shift_id,
                'shift' => $staffGroup->shift?->name,
                'shift_start' => $staffGroup->shift?->start_time,
                'shift_end' => $staffGroup->shift?->end_time,
                'zone_id' => $staffGroup->zone_id,
                'zone' => $staffGroup->zone?->name,
                'vehicle_id' => $staffGroup->vehicle_id,
                'vehicle' => trim(($staffGroup->vehicle?->code ?? '').' - '.($staffGroup->vehicle?->name ?? '')),
                'vehicle_capacity' => (int) ($staffGroup->vehicle?->occupant_capacity ?? 0),
                'driver_employee_id' => $staffGroup->driver_employee_id,
                'driver' => $this->employeeCard($staffGroup->driver),
                'helpers' => $staffGroup->helpers->map(fn (Employee $employee) => $this->employeeCard($employee))->values(),
                'helper_ids' => $staffGroup->helpers->pluck('id')->values()->all(),
                'weekdays' => $staffGroup->weekdays ?? [],
            ],
        ]);
    }

    public function bulkPlaceholder()
    {
        return view('admin.schedules.bulk-placeholder');
    }

    private function formViewData(?Schedule $schedule = null): array
    {
        $isEdit = $schedule !== null;

        return [
            'schedule' => $schedule,
            'weekdayFormLabels' => self::WEEKDAY_FORM_LABELS,
            'formBootstrap' => [
                'mode' => $isEdit ? 'edit' : 'create',
                'scheduleId' => $schedule?->id,
                'validateUrl' => route('admin.schedules.validate-availability'),
                'groupSearchUrl' => route('admin.schedules.staff-groups.search'),
                'groupTemplateUrl' => url('admin/schedules/staff-groups'),
                'employeeSearchUrl' => route('admin.staff-groups.employees.search'),
                'selectedGroup' => $schedule?->staffGroup ? [
                    'id' => $schedule->staff_group_id,
                    'name' => $schedule->staffGroup->name,
                    'label' => $schedule->staffGroup->name,
                ] : null,
                'selectedDriver' => $schedule?->driver ? $this->employeeCard($schedule->driver) : null,
                'selectedHelpers' => $schedule
                    ? $schedule->helpers->map(fn (Employee $employee) => $this->employeeCard($employee))->values()->all()
                    : [],
                'selectedWeekdays' => $schedule?->weekdays_snapshot ?? [],
                'startDate' => $isEdit ? $schedule->schedule_date->format('Y-m-d') : now()->format('Y-m-d'),
                'endDate' => $isEdit ? $schedule->schedule_date->format('Y-m-d') : now()->addDays(14)->format('Y-m-d'),
                'shiftId' => $schedule?->shift_id,
                'zoneId' => $schedule?->zone_id,
                'vehicleId' => $schedule?->vehicle_id,
                'observations' => $schedule?->observations,
                'groupPreview' => $isEdit ? [
                    'name' => $schedule->staffGroup?->name,
                    'zone' => $schedule->zone?->name,
                    'shift' => trim(($schedule->shift?->name ?? '').' ('.substr((string) $schedule->shift?->start_time, 0, 8).' - '.substr((string) $schedule->shift?->end_time, 0, 8).')'),
                    'vehicle' => trim(($schedule->vehicle?->code ?? '').' - '.($schedule->vehicle?->name ?? '')),
                ] : null,
            ],
        ];
    }

    private function validateSchedulePayload(Request $request, ?Schedule $schedule = null): array
    {
        $this->sanitizeScheduleRequest($request);

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'staff_group_id' => ['required', 'exists:staff_groups,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_employee_id' => ['required', 'exists:employees,id'],
            'helper_ids' => ['nullable', 'array'],
            'helper_ids.*' => ['integer', 'distinct', 'exists:employees,id'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', Rule::in(array_keys(self::WEEKDAY_FORM_LABELS))],
            'observations' => ['nullable', 'string', 'max:2000'],
        ], $this->scheduleValidationMessages(), $this->scheduleValidationAttributes());

        $helperIds = collect($validated['helper_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (in_array((int) $validated['driver_employee_id'], $helperIds, true)) {
            throw ValidationException::withMessages([
                'helper_ids' => ['El conductor no puede repetirse como ayudante.'],
            ]);
        }

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $maxHelpers = max(0, (int) $vehicle->occupant_capacity - 1);
        if (count($helperIds) > $maxHelpers) {
            throw ValidationException::withMessages([
                'helper_ids' => ['El vehículo admite como máximo '.$maxHelpers.' ayudante(s).'],
            ]);
        }
        if ($maxHelpers > 0 && $helperIds === []) {
            throw ValidationException::withMessages([
                'helper_ids' => ['Registre al menos un ayudante.'],
            ]);
        }

        $validated['weekdays'] = collect($validated['weekdays'])
            ->map(fn ($day) => (int) $day)
            ->unique()
            ->sort()
            ->values()
            ->all();
        $validated['helper_ids'] = $helperIds;

        return $validated;
    }

    private function sanitizeScheduleRequest(Request $request): void
    {
        $helperIds = collect($request->input('helper_ids', []))
            ->filter(fn ($id) => $id !== null && $id !== '' && $id !== '0')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $request->merge(['helper_ids' => $helperIds]);
    }

    private function scheduleValidationMessages(): array
    {
        return [
            'start_date.required' => 'Ingrese la fecha de inicio.',
            'start_date.date' => 'La fecha de inicio no es válida.',
            'end_date.required' => 'Ingrese la fecha de fin.',
            'end_date.date' => 'La fecha de fin no es válida.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser mayor o igual a la fecha de inicio.',
            'staff_group_id.required' => 'Seleccione un grupo de personal.',
            'staff_group_id.exists' => 'El grupo de personal seleccionado no es válido.',
            'shift_id.required' => 'Seleccione un turno (se carga al elegir el grupo).',
            'shift_id.exists' => 'El turno seleccionado no es válido.',
            'zone_id.required' => 'Seleccione una zona (se carga al elegir el grupo).',
            'zone_id.exists' => 'La zona seleccionada no es válida.',
            'vehicle_id.required' => 'Seleccione un vehículo (se carga al elegir el grupo).',
            'vehicle_id.exists' => 'El vehículo seleccionado no es válido.',
            'driver_employee_id.required' => 'Seleccione el conductor.',
            'driver_employee_id.exists' => 'El conductor seleccionado no es válido.',
            'helper_ids.*.integer' => 'Cada ayudante debe ser un registro válido.',
            'helper_ids.*.distinct' => 'No repita ayudantes en la programación.',
            'helper_ids.*.exists' => 'Uno de los ayudantes seleccionados no es válido.',
            'weekdays.required' => 'Seleccione al menos un día de trabajo.',
            'weekdays.min' => 'Seleccione al menos un día de trabajo.',
            'weekdays.*.integer' => 'Los días de trabajo no son válidos.',
            'weekdays.*.in' => 'Uno de los días de trabajo seleccionados no es válido.',
            'observations.max' => 'Las observaciones no pueden superar los 2000 caracteres.',
        ];
    }

    private function scheduleValidationAttributes(): array
    {
        return [
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'staff_group_id' => 'grupo de personal',
            'shift_id' => 'turno',
            'zone_id' => 'zona',
            'vehicle_id' => 'vehículo',
            'driver_employee_id' => 'conductor',
            'helper_ids' => 'ayudantes',
            'helper_ids.*' => 'ayudante',
            'weekdays' => 'días de trabajo',
            'weekdays.*' => 'día de trabajo',
            'observations' => 'observaciones',
        ];
    }

    private function payload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'schedule_date' => $schedule->schedule_date?->format('d/m/Y'),
            'status' => $schedule->status,
            'zone' => $schedule->zone?->name,
            'shift' => $schedule->shift?->name,
            'vehicle' => trim(($schedule->vehicle?->name ?? '').' '.($schedule->vehicle?->code ?? '')),
            'driver' => trim(($schedule->driver?->names ?? '').' '.($schedule->driver?->last_names ?? '')),
            'helpers' => $schedule->helpers->map(fn (Employee $employee) => trim($employee->names.' '.$employee->last_names))->values()->all(),
        ];
    }

    private function employeeCard(?Employee $employee): ?array
    {
        if (! $employee) {
            return null;
        }

        $employee->loadMissing('employeeType');

        return [
            'id' => $employee->id,
            'full_name' => trim($employee->names.' '.$employee->last_names),
            'dni' => $employee->dni,
            'role' => $employee->employeeType?->name ?? 'Personal',
        ];
    }

    private function logChange(Schedule $schedule, string $action, string $description, ?int $userId, array $helperIds = []): void
    {
        ScheduleChangeLog::create([
            'schedule_id' => $schedule->id,
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'snapshot' => [
                'status' => $schedule->status,
                'schedule_date' => $schedule->schedule_date?->toDateString(),
                'driver_employee_id' => $schedule->driver_employee_id,
                'helper_ids' => $helperIds !== [] ? $helperIds : $schedule->helpers()->pluck('employees.id')->all(),
            ],
        ]);
    }
}
