<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Trip;
use App\Models\TripLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TripController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $trip = $this->ownedTrips($request->user())
            ->where('status', Trip::STATUS_IN_PROGRESS)
            ->with(['schedule.shift', 'schedule.zone', 'schedule.vehicle', 'locations'])
            ->first();

        return response()->json(['data' => $trip ? $this->tripPayload($trip, true) : null]);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $trips = $this->ownedTrips($request->user())
            ->with(['schedule.shift', 'schedule.zone', 'schedule.vehicle'])
            ->withCount('locations')
            ->when(isset($validated['start_date']), fn ($query) => $query->whereDate('started_at', '>=', $validated['start_date']))
            ->when(isset($validated['end_date']), fn ($query) => $query->whereDate('started_at', '<=', $validated['end_date']))
            ->orderByDesc('started_at')
            ->paginate(20);

        return response()->json([
            'data' => $trips->getCollection()->map(fn (Trip $trip) => $this->tripPayload($trip)),
            'meta' => [
                'current_page' => $trips->currentPage(),
                'last_page' => $trips->lastPage(),
                'per_page' => $trips->perPage(),
                'total' => $trips->total(),
            ],
        ]);
    }

    public function show(Request $request, int $trip): JsonResponse
    {
        $trip = $this->ownedTrips($request->user())
            ->with(['schedule.shift', 'schedule.zone', 'schedule.vehicle', 'locations'])
            ->findOrFail($trip);

        return response()->json(['data' => $this->tripPayload($trip, true)]);
    }

    public function start(Request $request, int $schedule): JsonResponse
    {
        $location = $this->validateLocation($request);

        $trip = DB::transaction(function () use ($request, $schedule, $location) {
            Employee::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            $schedule = Schedule::query()
                ->whereKey($schedule)
                ->where('driver_employee_id', $request->user()->id)
                ->lockForUpdate()
                ->with(['shift', 'zone', 'vehicle'])
                ->firstOrFail();

            abort_unless($schedule->status === Schedule::STATUS_PROGRAMADO, 422, 'La programación no está disponible para iniciar.');
            abort_unless($schedule->schedule_date->isToday(), 422, 'Solo se puede iniciar un recorrido programado para hoy.');
            abort_if(
                $schedule->trip()->exists(),
                409,
                'Esta programación ya tiene un recorrido registrado.'
            );
            abort_if(
                $schedule->attendances()->count() !== 1 + $schedule->helpers()->count(),
                422,
                'Registre la asistencia completa de la cuadrilla antes de iniciar el recorrido.'
            );
            abort_unless(
                ! $schedule->attendances()->where('status', '!=', 'Presente')->exists(),
                422,
                'Todos los integrantes de la cuadrilla deben figurar presentes para iniciar el recorrido.'
            );
            abort_unless(
                $schedule->attendances()
                    ->where('employee_id', $request->user()->id)
                    ->where('status', 'Presente')
                    ->exists(),
                422,
                'El conductor debe figurar presente para iniciar el recorrido.'
            );
            abort_if(
                $this->ownedTrips($request->user())->where('status', Trip::STATUS_IN_PROGRESS)->exists(),
                409,
                'Ya existe un recorrido municipal en curso para este conductor.'
            );

            $trip = Trip::create([
                'schedule_id' => $schedule->id,
                'status' => Trip::STATUS_IN_PROGRESS,
                'started_at' => now(),
                'start_latitude' => $location['latitude'],
                'start_longitude' => $location['longitude'],
            ]);
            $this->persistLocation($trip, $location);

            return $trip->load(['schedule.shift', 'schedule.zone', 'schedule.vehicle', 'locations']);
        });

        return response()->json([
            'message' => 'Recorrido municipal iniciado correctamente.',
            'data' => $this->tripPayload($trip, true),
        ], 201);
    }

    public function storeLocation(Request $request, int $trip): JsonResponse
    {
        $location = $this->validateLocation($request);

        DB::transaction(function () use ($request, $trip, $location) {
            $trip = $this->ownedTrips($request->user())
                ->where('status', Trip::STATUS_IN_PROGRESS)
                ->lockForUpdate()
                ->findOrFail($trip);

            $this->persistLocation($trip, $location);
        });

        return response()->json(['message' => 'Ubicación del recorrido registrada correctamente.'], 201);
    }

    public function finish(Request $request, int $trip): JsonResponse
    {
        $location = $this->validateLocation($request);

        $trip = DB::transaction(function () use ($request, $trip, $location) {
            $trip = $this->ownedTrips($request->user())
                ->where('status', Trip::STATUS_IN_PROGRESS)
                ->lockForUpdate()
                ->findOrFail($trip);

            $this->persistLocation($trip, $location);
            $trip->update([
                'status' => Trip::STATUS_COMPLETED,
                'finished_at' => now(),
                'finish_latitude' => $location['latitude'],
                'finish_longitude' => $location['longitude'],
            ]);

            return $trip->fresh()->load(['schedule.shift', 'schedule.zone', 'schedule.vehicle', 'locations']);
        });

        return response()->json([
            'message' => 'Recorrido municipal finalizado correctamente.',
            'data' => $this->tripPayload($trip, true),
        ]);
    }

    private function ownedTrips(Employee $employee)
    {
        return Trip::query()->whereHas('schedule', fn ($query) => $query->where('driver_employee_id', $employee->id));
    }

    private function validateLocation(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'between:0,10000'],
            'recorded_at' => ['nullable', 'date'],
        ]);
    }

    private function persistLocation(Trip $trip, array $location): TripLocation
    {
        return $trip->locations()->create([
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'accuracy_meters' => $location['accuracy_meters'] ?? null,
            'recorded_at' => $location['recorded_at'] ?? now(),
        ]);
    }

    private function tripPayload(Trip $trip, bool $includeTrack = false): array
    {
        $locations = $includeTrack ? $trip->locations : collect();
        $payload = [
            'id' => $trip->id,
            'status' => $trip->status,
            'started_at' => $trip->started_at,
            'finished_at' => $trip->finished_at,
            'service' => [
                'schedule_id' => $trip->schedule->id,
                'date' => $trip->schedule->schedule_date->toDateString(),
                'shift' => $trip->schedule->shift->name,
                'zone' => [
                    'id' => $trip->schedule->zone->id,
                    'name' => $trip->schedule->zone->name,
                    'department' => $trip->schedule->zone->department,
                    'province' => $trip->schedule->zone->province,
                    'district' => $trip->schedule->zone->district,
                    'coordinates' => $trip->schedule->zone->coordinates,
                ],
                'vehicle' => [
                    'id' => $trip->schedule->vehicle->id,
                    'code' => $trip->schedule->vehicle->code,
                    'name' => $trip->schedule->vehicle->name,
                ],
            ],
            'start' => ['latitude' => $trip->start_latitude, 'longitude' => $trip->start_longitude],
            'finish' => $trip->finished_at ? [
                'latitude' => $trip->finish_latitude,
                'longitude' => $trip->finish_longitude,
            ] : null,
            'location_count' => $includeTrack ? $locations->count() : $trip->locations_count,
        ];

        if ($includeTrack) {
            $payload['track'] = [
                'type' => 'LineString',
                'coordinates' => $locations->map(fn (TripLocation $location) => [
                    (float) $location->longitude,
                    (float) $location->latitude,
                ])->values(),
            ];
            $payload['locations'] = $locations->map(fn (TripLocation $location) => [
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'accuracy_meters' => $location->accuracy_meters,
                'recorded_at' => $location->recorded_at,
            ])->values();
        }

        return $payload;
    }
}
