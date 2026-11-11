<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoMobileSeeder extends Seeder
{
    private const DRIVER_EMAIL = 'conductor.demo@muniruta.test';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Los datos demo de MuniRuta solo se pueden instalar en el entorno local.');
        }

        $this->command?->info('Preparando datos de prueba de MuniRuta en la base de desarrollo.');

        $password = Str::random(24);

        $result = DB::transaction(function () use ($password) {
            $driverType = EmployeeType::firstOrCreate(
                ['name' => 'Conductor'],
                ['description' => 'Personal autorizado para operar vehículos municipales.']
            );
            $helperType = EmployeeType::firstOrCreate(
                ['name' => 'Limpiador'],
                ['description' => 'Personal de apoyo a los servicios municipales de recolección.']
            );

            $driver = Employee::updateOrCreate(
                ['email' => self::DRIVER_EMAIL],
                [
                    'employee_type_id' => $driverType->id,
                    'dni' => $this->availableDni('70999001', self::DRIVER_EMAIL),
                    'license' => 'A12345678',
                    'names' => 'Carlos Demo',
                    'last_names' => 'Conductor Municipal',
                    'birth_date' => '1990-05-15',
                    'phone' => '999000101',
                    'password' => $password,
                    'address' => 'Base municipal de operaciones',
                    'status' => 'Activo',
                ]
            );

            $helperOne = Employee::updateOrCreate(
                ['email' => 'auxiliar.demo1@muniruta.test'],
                [
                    'employee_type_id' => $helperType->id,
                    'dni' => $this->availableDni('70999002', 'auxiliar.demo1@muniruta.test'),
                    'license' => null,
                    'names' => 'Lucía Demo',
                    'last_names' => 'Auxiliar Uno',
                    'birth_date' => '1994-08-20',
                    'phone' => '999000102',
                    'password' => Str::password(20),
                    'address' => 'Base municipal de operaciones',
                    'status' => 'Activo',
                ]
            );

            $helperTwo = Employee::updateOrCreate(
                ['email' => 'auxiliar.demo2@muniruta.test'],
                [
                    'employee_type_id' => $helperType->id,
                    'dni' => $this->availableDni('70999003', 'auxiliar.demo2@muniruta.test'),
                    'license' => null,
                    'names' => 'Diego Demo',
                    'last_names' => 'Auxiliar Dos',
                    'birth_date' => '1992-03-11',
                    'phone' => '999000103',
                    'password' => Str::password(20),
                    'address' => 'Base municipal de operaciones',
                    'status' => 'Activo',
                ]
            );

            $district = DB::table('ubigeo_districts as districts')
                ->join('ubigeo_provinces as provinces', 'provinces.id', '=', 'districts.province_id')
                ->join('ubigeo_departments as departments', 'departments.id', '=', 'districts.department_id')
                ->where('districts.code', config('zones.default_district_code', '140105'))
                ->first([
                    'districts.id',
                    'districts.name as district',
                    'provinces.name as province',
                    'departments.name as department',
                ]);

            if (! $district) {
                throw new RuntimeException('No se encontró el UBIGEO municipal configurado para crear la zona demo.');
            }

            $zone = Zone::updateOrCreate(
                ['name' => 'Zona demo MuniRuta'],
                [
                    'department' => $district->department,
                    'province' => $district->province,
                    'district' => $district->district,
                    'ubigeo_district_id' => $district->id,
                    'description' => 'Zona de ejemplo para probar la aplicación móvil MuniRuta.',
                    'average_waste' => 85.00,
                    'status' => 'Activo',
                    'coordinates' => [
                        ['latitude' => -6.7518, 'longitude' => -79.8488],
                        ['latitude' => -6.7536, 'longitude' => -79.8422],
                        ['latitude' => -6.7574, 'longitude' => -79.8446],
                        ['latitude' => -6.7558, 'longitude' => -79.8504],
                    ],
                ]
            );

            $shift = Shift::updateOrCreate(
                ['name' => 'Turno demo MuniRuta'],
                [
                    'start_time' => '06:00:00',
                    'end_time' => '14:00:00',
                    'description' => 'Turno de ejemplo para pruebas de la aplicación móvil.',
                ]
            );

            $brand = Brand::firstOrCreate(
                ['name' => 'Flota demo municipal'],
                ['description' => 'Marca de ejemplo para pruebas de MuniRuta.']
            );
            $model = BrandModel::firstOrCreate(
                ['brand_id' => $brand->id, 'name' => 'Recolector demo'],
                ['description' => 'Modelo de ejemplo para una unidad de recolección.']
            );
            $vehicleType = VehicleType::firstOrCreate(
                ['name' => 'Camión recolector demo'],
                ['description' => 'Vehículo de ejemplo para las pruebas de la app móvil.']
            );
            $color = Color::firstOrCreate(
                ['name' => 'Verde demo'],
                ['hex' => '#147D68']
            );
            $vehicle = Vehicle::updateOrCreate(
                ['code' => 'DEMO-MUNI-001'],
                [
                    'name' => 'Unidad recolectora MuniRuta',
                    'year' => (int) now()->format('Y'),
                    'load_capacity' => 5000,
                    'fuel_capacity' => 120,
                    'compact_capacity' => 8000,
                    'occupant_capacity' => 4,
                    'description' => 'Unidad ficticia de prueba para la aplicación móvil.',
                    'type_id' => $vehicleType->id,
                    'brand_id' => $brand->id,
                    'model_id' => $model->id,
                    'color_id' => $color->id,
                ]
            );

            $existingScheduleIds = Schedule::query()
                ->where('driver_employee_id', $driver->id)
                ->where('zone_id', $zone->id)
                ->pluck('id');

            if ($existingScheduleIds->isNotEmpty()) {
                $tripIds = DB::table('trips')
                    ->whereIn('schedule_id', $existingScheduleIds)
                    ->pluck('id');

                DB::table('trip_locations')->whereIn('trip_id', $tripIds)->delete();
                DB::table('trips')->whereIn('schedule_id', $existingScheduleIds)->delete();
                DB::table('attendances')->whereIn('schedule_id', $existingScheduleIds)->delete();
                DB::table('schedule_change_logs')->whereIn('schedule_id', $existingScheduleIds)->delete();
                Schedule::query()->whereIn('id', $existingScheduleIds)->delete();
            }

            $crewIds = [$helperOne->id, $helperTwo->id];
            $today = Carbon::today(config('app.timezone'));
            $schedules = collect([$today, $today->copy()->addDay()])
                ->map(function (Carbon $date) use ($driver, $shift, $zone, $vehicle, $crewIds) {
                    $schedule = Schedule::create([
                        'schedule_date' => $date->toDateString(),
                        'status' => Schedule::STATUS_PROGRAMADO,
                        'shift_id' => $shift->id,
                        'zone_id' => $zone->id,
                        'vehicle_id' => $vehicle->id,
                        'driver_employee_id' => $driver->id,
                        'weekdays_snapshot' => [$date->locale('es')->dayName],
                        'observations' => 'Ruta municipal de demostración para la app MuniRuta.',
                    ]);
                    $schedule->helpers()->sync($crewIds);

                    return $schedule;
                });

            return [
                'driver_id' => $driver->id,
                'zone_id' => $zone->id,
                'vehicle_id' => $vehicle->id,
                'schedule_ids' => $schedules->pluck('id')->all(),
                'dates' => $schedules->map(fn (Schedule $schedule) => $schedule->schedule_date->toDateString())->all(),
            ];
        });

        $this->command?->newLine();
        $this->command?->info('Datos demo MuniRuta listos.');
        $this->command?->line('Correo: '.self::DRIVER_EMAIL);
        $this->command?->line('Contraseña: '.$password);
        $this->command?->line('Zona: Zona demo MuniRuta (ID '.$result['zone_id'].')');
        $this->command?->line('Unidad: DEMO-MUNI-001 (ID '.$result['vehicle_id'].')');
        $this->command?->line('Programaciones: '.implode(', ', $result['dates']));
        $this->command?->newLine();
        $this->command?->warn('El correo y la contraseña son exclusivamente para desarrollo local.');
    }

    private function availableDni(string $candidate, string $email): string
    {
        $number = (int) $candidate;

        while (
            Employee::query()
                ->where('dni', (string) $number)
                ->where('email', '!=', $email)
                ->exists()
        ) {
            $number++;
        }

        return (string) $number;
    }
}
