<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Trip;
use App\Models\TripRating;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoCitizenExperienceSeeder extends Seeder
{
    private const CITIZEN_EMAIL = 'datos.ciudadano.demo@muniruta.test';

    private const PASSWORD = 'conductor';

    private const SCHEDULE_MARKER = 'MUNITEST-CITIZEN-5';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Los datos de demostración solo se pueden instalar en el entorno local.');
        }

        $zone = Zone::query()
            ->where('name', 'Zona demo MuniRuta')
            ->where('status', 'Activo')
            ->first();
        $driver = Employee::query()
            ->where('email', 'conductor.demo@muniruta.test')
            ->first();
        $shift = Shift::query()->where('name', 'Turno demo MuniRuta')->first();
        $vehicle = Vehicle::query()->where('code', 'DEMO-MUNI-001')->first();

        if (! $zone || ! $driver || ! $shift || ! $vehicle) {
            throw new RuntimeException('Faltan los datos base de MuniRuta. Ejecuta primero el seeder DemoMobileSeeder.');
        }

        $citizen = User::query()->firstOrCreate(
            ['email' => self::CITIZEN_EMAIL],
            [
                'name' => 'Andrea Demo',
                'surnames' => 'Ciudadana de Prueba',
                'dni' => $this->availableDni(),
                'password' => self::PASSWORD,
                'role' => 'CIUDADANO',
                'status' => true,
                'zone_id' => $zone->id,
            ],
        );

        if (
            mb_strtoupper(trim((string) $citizen->role)) !== 'CIUDADANO'
            || (int) $citizen->zone_id !== (int) $zone->id
            || ! Hash::check(self::PASSWORD, $citizen->password)
        ) {
            throw new RuntimeException('La cuenta demo ya existe con datos distintos; no se modificó.');
        }

        $this->seedZoneSamples(
            $zone,
            $driver,
            $shift,
            $vehicle,
            $citizen,
            self::SCHEDULE_MARKER,
            [2, 4],
        );

        $centerZone = Zone::query()
            ->where('name', 'Zona Centro JLO')
            ->where('status', 'Activo')
            ->first();
        if (! $centerZone) {
            throw new RuntimeException('No se encontró la zona activa Centro JLO para cargar los datos solicitados.');
        }

        $this->seedZoneSamples(
            $centerZone,
            $this->centerDriver(),
            $shift,
            $vehicle,
            null,
            'MUNITEST-CENTRO-CITIZEN-5',
            [1, 2],
        );

        $this->command?->info('Datos ficticios listos: 5 programaciones en Zona demo MuniRuta y 5 en Centro JLO.');
        $this->command?->line('Centro JLO: 3 recorridos históricos, 15 puntos de ruta y 2 próximas programaciones.');
        $this->command?->line('Correo: '.self::CITIZEN_EMAIL);
        $this->command?->line('Contraseña: '.self::PASSWORD);
        $this->command?->line('Zona de la cuenta demo: '.$zone->name);
    }

    /**
     * @param  array{0: int, 1: int}  $futureDays
     */
    private function seedZoneSamples(
        Zone $zone,
        Employee $driver,
        Shift $shift,
        Vehicle $vehicle,
        ?User $ratingUser,
        string $markerPrefix,
        array $futureDays,
    ): void {
        DB::transaction(function () use ($zone, $driver, $shift, $vehicle, $ratingUser, $markerPrefix, $futureDays) {
            $today = Carbon::today(config('app.timezone'));
            $route = $this->routeCoordinates($zone);
            $start = $route[0];
            $finish = $route[count($route) - 1];
            $samples = [
                ['key' => 'historial-01', 'days' => -7, 'status' => Schedule::STATUS_FINALIZADO],
                ['key' => 'historial-02', 'days' => -3, 'status' => Schedule::STATUS_FINALIZADO],
                ['key' => 'historial-03', 'days' => -1, 'status' => Schedule::STATUS_FINALIZADO],
                ['key' => 'programacion-01', 'days' => $futureDays[0], 'status' => Schedule::STATUS_PROGRAMADO],
                ['key' => 'programacion-02', 'days' => $futureDays[1], 'status' => Schedule::STATUS_PROGRAMADO],
            ];
            $completedTrips = [];

            foreach ($samples as $index => $sample) {
                $date = $today->copy()->addDays($sample['days']);
                $schedule = Schedule::query()->firstOrCreate(
                    ['observations' => $markerPrefix.':'.$sample['key']],
                    [
                        'schedule_date' => $date->toDateString(),
                        'status' => $sample['status'],
                        'shift_id' => $shift->id,
                        'zone_id' => $zone->id,
                        'vehicle_id' => $vehicle->id,
                        'driver_employee_id' => $driver->id,
                        'weekdays_snapshot' => [$date->locale('es')->dayName],
                    ],
                );

                if ($sample['status'] !== Schedule::STATUS_FINALIZADO) {
                    continue;
                }

                $startedAt = $date->copy()->setTime(6, 0)->addMinutes($index * 10);
                $finishedAt = $startedAt->copy()->addMinutes(42);
                $trip = Trip::query()->firstOrCreate(
                    ['schedule_id' => $schedule->id],
                    [
                        'status' => Trip::STATUS_COMPLETED,
                        'started_at' => $startedAt,
                        'finished_at' => $finishedAt,
                        'start_latitude' => $start[0],
                        'start_longitude' => $start[1],
                        'finish_latitude' => $finish[0],
                        'finish_longitude' => $finish[1],
                    ],
                );

                if (! $trip->locations()->exists()) {
                    foreach ($route as $pointIndex => [$latitude, $longitude]) {
                        $trip->locations()->create([
                            'latitude' => $latitude,
                            'longitude' => $longitude,
                            'accuracy_meters' => 8.0,
                            'recorded_at' => $startedAt->copy()->addMinutes($pointIndex * 10),
                        ]);
                    }
                }

                $completedTrips[] = $trip;
            }

            if ($ratingUser && $completedTrips !== []) {
                TripRating::query()->firstOrCreate(
                    ['trip_id' => $completedTrips[0]->id, 'user_id' => $ratingUser->id],
                    [
                        'rating' => 5,
                        'comment' => 'Buen servicio, recorrido de demostración.',
                    ],
                );
            }
        });
    }

    /**
     * @return list<array{0: float, 1: float}>
     */
    private function routeCoordinates(Zone $zone): array
    {
        $coordinates = array_values(array_filter(
            $zone->coordinates ?? [],
            fn ($point) => is_array($point)
                && is_numeric($point['latitude'] ?? null)
                && is_numeric($point['longitude'] ?? null),
        ));

        if (count($coordinates) < 3) {
            throw new RuntimeException("La zona {$zone->name} no tiene coordenadas suficientes para generar un recorrido demo.");
        }

        $latitude = array_sum(array_map(
            fn ($point) => (float) $point['latitude'],
            $coordinates,
        )) / count($coordinates);
        $longitude = array_sum(array_map(
            fn ($point) => (float) $point['longitude'],
            $coordinates,
        )) / count($coordinates);

        return [
            [$latitude - 0.0008, $longitude - 0.0008],
            [$latitude - 0.0004, $longitude + 0.0005],
            [$latitude + 0.0002, $longitude + 0.0009],
            [$latitude + 0.0008, $longitude + 0.0003],
            [$latitude + 0.0007, $longitude - 0.0008],
        ];
    }

    private function centerDriver(): Employee
    {
        $type = EmployeeType::query()->firstOrCreate(
            ['name' => 'Conductor'],
            ['description' => 'Personal autorizado para operar vehículos municipales.'],
        );

        return Employee::query()->firstOrCreate(
            ['email' => 'conductor.centro.demo@muniruta.test'],
            [
                'employee_type_id' => $type->id,
                'dni' => $this->availableEmployeeDni(),
                'license' => 'A12345679',
                'names' => 'Marco Demo',
                'last_names' => 'Conductor Centro',
                'birth_date' => '1991-04-20',
                'phone' => '999000104',
                'password' => Str::password(24),
                'address' => 'Base municipal de operaciones',
                'status' => 'Activo',
            ],
        );
    }

    private function availableDni(): string
    {
        $number = 70999100;

        while (User::query()->where('dni', (string) $number)->exists()) {
            $number++;
        }

        return (string) $number;
    }

    private function availableEmployeeDni(): string
    {
        $number = 70999200;

        while (Employee::query()->where('dni', (string) $number)->exists()) {
            $number++;
        }

        return (string) $number;
    }
}
