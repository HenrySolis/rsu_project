<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Trip;
use App\Models\TripLocation;
use App\Models\TripRating;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CitizenServiceController extends Controller
{
    public function zones(): JsonResponse
    {
        $zones = Zone::query()
            ->where('status', 'Activo')
            ->orderBy('name')
            ->get()
            ->map(fn (Zone $zone) => $this->zonePayload($zone));

        return response()->json(['data' => $zones]);
    }

    public function locateZone(Request $request): JsonResponse
    {
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $matches = Zone::query()
            ->where('status', 'Activo')
            ->orderBy('id')
            ->get()
            ->filter(fn (Zone $zone) => $this->contains(
                $zone->coordinates ?? [],
                (float) $location['latitude'],
                (float) $location['longitude'],
            ))
            ->values();

        if ($matches->isEmpty()) {
            return response()->json(['message' => 'No encontramos una zona municipal en esta ubicación.'], 404);
        }

        if ($matches->count() > 1) {
            return response()->json(['message' => 'La ubicación pertenece a más de una zona; selecciona una manualmente.'], 409);
        }

        return response()->json(['data' => $this->zonePayload($matches->first())]);
    }

    public function updateZone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'zone_id' => ['required', 'integer', 'exists:zones,id'],
        ]);
        $zone = Zone::query()
            ->whereKey($validated['zone_id'])
            ->where('status', 'Activo')
            ->first();

        if (! $zone) {
            throw ValidationException::withMessages([
                'zone_id' => ['Selecciona una zona municipal activa.'],
            ]);
        }

        $request->user()->update(['zone_id' => $zone->id]);

        return response()->json([
            'message' => 'Zona ciudadana actualizada correctamente.',
            'data' => $this->zonePayload($zone),
        ]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureZone($user);
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $schedules = $this->zoneSchedules($user)
            ->where('status', Schedule::STATUS_PROGRAMADO)
            ->when(
                empty($validated['start_date']) && empty($validated['end_date']),
                fn ($query) => $query->whereDate('schedule_date', '>=', today())
            )
            ->when(isset($validated['start_date']), fn ($query) => $query->whereDate('schedule_date', '>=', $validated['start_date']))
            ->when(isset($validated['end_date']), fn ($query) => $query->whereDate('schedule_date', '<=', $validated['end_date']))
            ->orderBy('schedule_date')
            ->orderBy('shift_id')
            ->paginate(20);

        return response()->json([
            'data' => $schedules->getCollection()->map(fn (Schedule $schedule) => $this->schedulePayload($schedule)),
            'meta' => [
                'current_page' => $schedules->currentPage(),
                'last_page' => $schedules->lastPage(),
                'per_page' => $schedules->perPage(),
                'total' => $schedules->total(),
            ],
        ]);
    }

    public function schedule(Request $request, int $schedule): JsonResponse
    {
        $record = $this->zoneSchedules($request->user())->findOrFail($schedule);

        return response()->json(['data' => $this->schedulePayload($record)]);
    }

    public function trips(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureZone($user);
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $trips = $this->zoneTrips($user)
            ->with(['schedule.shift', 'schedule.zone', 'schedule.vehicle'])
            ->withCount('locations')
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->with(['ratings' => fn ($query) => $query->where('user_id', $user->id)])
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

    public function trip(Request $request, int $trip): JsonResponse
    {
        $record = $this->zoneTrips($request->user())
            ->with(['schedule.shift', 'schedule.zone', 'schedule.vehicle', 'schedule.driver', 'schedule.helpers', 'locations'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->with(['ratings' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->findOrFail($trip);

        return response()->json(['data' => $this->tripPayload($record, true)]);
    }

    public function rateTrip(Request $request, int $trip): JsonResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $record = $this->zoneTrips($request->user())
            ->where('status', Trip::STATUS_COMPLETED)
            ->findOrFail($trip);

        abort_if(
            TripRating::where('trip_id', $record->id)->where('user_id', $request->user()->id)->exists(),
            409,
            'Ya enviaste una valoración para este recorrido.'
        );

        $record->ratings()->create([
            'user_id' => $request->user()->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json(['message' => 'Gracias por calificar el servicio.'], 201);
    }

    private function ensureZone(User $user): void
    {
        abort_if(! $user->zone_id, 422, 'Selecciona una zona municipal para continuar.');
    }

    private function zoneSchedules(User $user)
    {
        $this->ensureZone($user);

        return Schedule::query()
            ->with([
                'shift:id,name,start_time,end_time',
                'zone:id,name,department,province,district,coordinates',
                'vehicle:id,code,name',
                'driver:id,names,last_names',
                'helpers:id,names,last_names',
                'trip:id,schedule_id,status,started_at,finished_at',
            ])
            ->where('zone_id', $user->zone_id);
    }

    private function zoneTrips(User $user)
    {
        $this->ensureZone($user);

        return Trip::query()
            ->whereHas('schedule', fn ($query) => $query->where('zone_id', $user->zone_id));
    }

    private function zonePayload(Zone $zone): array
    {
        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'department' => $zone->department,
            'province' => $zone->province,
            'district' => $zone->district,
            'description' => $zone->description,
            'coordinates' => $zone->coordinates,
        ];
    }

    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'date' => $schedule->schedule_date->toDateString(),
            'status' => $schedule->status,
            'shift' => [
                'id' => $schedule->shift->id,
                'name' => $schedule->shift->name,
                'starts_at' => $schedule->shift->start_time,
                'ends_at' => $schedule->shift->end_time,
            ],
            'service_zone' => $this->zonePayload($schedule->zone),
            'vehicle' => [
                'id' => $schedule->vehicle->id,
                'code' => $schedule->vehicle->code,
                'name' => $schedule->vehicle->name,
            ],
            'driver' => [
                'id' => $schedule->driver->id,
                'name' => trim($schedule->driver->names.' '.$schedule->driver->last_names),
            ],
            'crew' => $schedule->helpers->map(fn ($employee) => [
                'id' => $employee->id,
                'name' => trim($employee->names.' '.$employee->last_names),
            ])->values(),
            'attendance' => [],
            'trip' => $schedule->trip ? [
                'id' => $schedule->trip->id,
                'status' => $schedule->trip->status,
                'started_at' => $schedule->trip->started_at,
                'finished_at' => $schedule->trip->finished_at,
            ] : null,
        ];
    }

    private function tripPayload(Trip $trip, bool $includeTrack = false): array
    {
        $schedule = $trip->schedule;
        $locations = $includeTrack ? $trip->locations : collect();
        $myRating = $trip->ratings->first();
        $payload = [
            'id' => $trip->id,
            'status' => $trip->status,
            'started_at' => $trip->started_at,
            'finished_at' => $trip->finished_at,
            'service' => [
                'schedule_id' => $schedule->id,
                'date' => $schedule->schedule_date->toDateString(),
                'shift' => $schedule->shift->name,
                'zone' => $this->zonePayload($schedule->zone),
                'vehicle' => [
                    'code' => $schedule->vehicle->code,
                    'name' => $schedule->vehicle->name,
                ],
            ],
            'start' => ['latitude' => $trip->start_latitude, 'longitude' => $trip->start_longitude],
            'finish' => $trip->finished_at ? [
                'latitude' => $trip->finish_latitude,
                'longitude' => $trip->finish_longitude,
            ] : null,
            'location_count' => $includeTrack ? $locations->count() : $trip->locations_count,
            'average_rating' => $trip->ratings_avg_rating,
            'rating_count' => $trip->ratings_count ?? 0,
            'my_rating' => $myRating ? [
                'rating' => $myRating->rating,
                'comment' => $myRating->comment,
            ] : null,
        ];

        if ($includeTrack) {
            $payload['driver'] = [
                'name' => trim($schedule->driver->names.' '.$schedule->driver->last_names),
            ];
            $payload['crew'] = $schedule->helpers->map(fn ($employee) => [
                'name' => trim($employee->names.' '.$employee->last_names),
            ])->values();
            $payload['locations'] = $locations->map(fn (TripLocation $location) => [
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'accuracy_meters' => $location->accuracy_meters,
                'recorded_at' => $location->recorded_at,
            ])->values();
        }

        return $payload;
    }

    private function contains(array $coordinates, float $latitude, float $longitude): bool
    {
        $inside = false;
        $count = count($coordinates);
        if ($count < 3) {
            return false;
        }

        for ($current = 0, $previous = $count - 1; $current < $count; $previous = $current++) {
            $point = $coordinates[$current];
            $prior = $coordinates[$previous];
            if (! is_array($point) || ! is_array($prior) || ! isset($point['latitude'], $point['longitude'], $prior['latitude'], $prior['longitude'])) {
                continue;
            }

            $currentLatitude = (float) $point['latitude'];
            $currentLongitude = (float) $point['longitude'];
            $previousLatitude = (float) $prior['latitude'];
            $previousLongitude = (float) $prior['longitude'];

            $cross = ($longitude - $previousLongitude) * ($currentLatitude - $previousLatitude)
                - ($latitude - $previousLatitude) * ($currentLongitude - $previousLongitude);
            if (abs($cross) < 0.00000001
                && $longitude >= min($previousLongitude, $currentLongitude)
                && $longitude <= max($previousLongitude, $currentLongitude)
                && $latitude >= min($previousLatitude, $currentLatitude)
                && $latitude <= max($previousLatitude, $currentLatitude)) {
                return true;
            }

            $crossesLatitude = ($currentLatitude > $latitude) !== ($previousLatitude > $latitude);
            if ($crossesLatitude
                && $longitude < ($previousLongitude - $currentLongitude)
                    * ($latitude - $currentLatitude)
                    / ($previousLatitude - $currentLatitude)
                    + $currentLongitude) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
