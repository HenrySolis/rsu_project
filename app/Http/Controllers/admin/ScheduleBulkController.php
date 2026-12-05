<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\ScheduleBulkProgrammingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleBulkController extends Controller
{
    public function __construct(private ScheduleBulkProgrammingService $bulk) {}

    public function index()
    {
        return view('admin.schedules.bulk', [
            'shifts' => Shift::orderBy('start_time')->get(['id', 'name', 'start_time', 'end_time']),
            'defaultStart' => now()->addDay()->format('Y-m-d'),
            'defaultEnd' => now()->addDays(14)->format('Y-m-d'),
        ]);
    }

    /**
     * Grupos activos con sus datos precargados y los feriados del rango.
     */
    public function groups(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
        ], $this->messages(), $this->attributes());

        [$start, $end] = $this->range($validated);

        return response()->json([
            'groups' => $this->bulk->groupsForRange($start, $end, $validated['shift_id'] ?? null),
            'holidays' => $this->bulk->holidaysBetween($start, $end),
        ]);
    }

    public function validateBulk(Request $request): JsonResponse
    {
        [$start, $end, $rows] = $this->validatedPayload($request);

        return response()->json($this->bulk->validateRows($start, $end, $rows));
    }

    public function store(Request $request): JsonResponse
    {
        [$start, $end, $rows] = $this->validatedPayload($request);

        $result = $this->bulk->store($start, $end, $rows, $request->user()?->id);

        if (! $result['ok']) {
            $summary = $result['validation']['summary'];
            $message = $summary['ok'] + $summary['errors'] === 0
                ? 'No hay grupos con fechas laborables para programar en el rango seleccionado.'
                : 'Debe corregir las inconsistencias antes de guardar.';

            return response()->json([
                'message' => $message,
                'validation' => $result['validation'],
            ], 422);
        }

        return response()->json([
            'message' => $result['count'].' programación(es) generada(s) para '.$result['groups'].' grupo(s) correctamente.',
            'batch_uuid' => $result['batch_uuid'],
            'count' => $result['count'],
            'groups' => $result['groups'],
            'skipped' => $result['skipped'],
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: array<int, array<string, mixed>>}
     */
    private function validatedPayload(Request $request): array
    {
        $rawGroups = $request->input('groups');
        if (is_array($rawGroups)) {
            $normalizedGroups = array_map(function ($row) {
                if (! is_array($row)) {
                    return $row;
                }
                $helpers = is_array($row['helper_ids'] ?? null) ? $row['helper_ids'] : [];
                $row['helper_ids'] = array_values(array_filter(
                    $helpers,
                    static fn ($id) => $id !== null && $id !== ''
                ));

                return $row;
            }, $rawGroups);

            $request->merge(['groups' => $normalizedGroups]);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'groups' => ['required', 'array', 'min:1'],
            'groups.*.staff_group_id' => ['required', 'integer', 'distinct', 'exists:staff_groups,id'],
            'groups.*.driver_employee_id' => ['nullable', 'integer'],
            'groups.*.helper_ids' => ['nullable', 'array'],
            'groups.*.helper_ids.*' => ['integer'],
        ], $this->messages(), $this->attributes());

        [$start, $end] = $this->range($validated);

        return [$start, $end, $validated['groups']];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(array $validated): array
    {
        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();

        abort_if(
            $start->diffInDays($end) > ScheduleBulkProgrammingService::MAX_RANGE_DAYS,
            422,
            'El rango máximo para la programación masiva es de '.ScheduleBulkProgrammingService::MAX_RANGE_DAYS.' días.'
        );

        return [$start, $end];
    }

    private function messages(): array
    {
        return [
            'start_date.required' => 'Ingrese la fecha de inicio.',
            'end_date.required' => 'Ingrese la fecha de fin.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser mayor o igual a la fecha de inicio.',
            'groups.required' => 'No hay grupos para programar.',
            'groups.min' => 'No hay grupos para programar.',
            'groups.*.staff_group_id.distinct' => 'Un grupo está repetido en la programación.',
            'groups.*.driver_employee_id.required' => 'Todos los grupos deben tener un conductor.',
            'groups.*.driver_employee_id.exists' => 'Un conductor seleccionado ya no existe.',
            'groups.*.helper_ids.*.distinct' => 'No repita ayudantes dentro de un grupo.',
            'groups.*.helper_ids.*.exists' => 'Un ayudante seleccionado ya no existe.',
        ];
    }

    private function attributes(): array
    {
        return [
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'shift_id' => 'turno',
        ];
    }
}
