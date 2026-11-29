<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Trip;
use App\Models\TripRating;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitizenApiTest extends TestCase
{
    use RefreshDatabase;

    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay());
        $this->zone = $this->createZone('Zona Centro');
    }

    public function test_citizen_can_register_locate_a_zone_and_restore_their_session(): void
    {
        $this->getJson('/api/v1/citizen/zones/locate?latitude=-12.045&longitude=-77.045')
            ->assertOk()
            ->assertJsonPath('data.id', $this->zone->id);

        $this->getJson('/api/v1/citizen/zones/locate?latitude=-12.08&longitude=-77.08')
            ->assertNotFound();

        $registered = $this->postJson('/api/v1/citizen/auth/register', [
            'dni' => '12345678',
            'name' => 'Rosa',
            'surnames' => 'Pérez Soto',
            'email' => 'rosa@example.test',
            'password' => 'clave-segura-123',
            'zone_id' => $this->zone->id,
        ])->assertCreated()
            ->assertJsonPath('citizen.zone.id', $this->zone->id);

        $token = $registered->json('access_token');

        $this->withToken($token)->getJson('/api/v1/citizen/auth/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Rosa')
            ->assertJsonPath('data.zone.name', 'Zona Centro');

        $this->postJson('/api/v1/citizen/auth/login', [
            'email' => 'rosa@example.test',
            'password' => 'clave-segura-123',
        ])->assertOk()
            ->assertJsonPath('citizen.dni', '12345678');
    }

    public function test_citizen_can_change_to_an_active_zone_only(): void
    {
        $citizen = $this->createCitizen('cambio@example.test', $this->zone);
        $token = $citizen->createToken('test')->plainTextToken;
        $newZone = $this->createZone('Zona Norte');

        $this->withToken($token)->putJson('/api/v1/citizen/zone', [
            'zone_id' => $newZone->id,
        ])->assertOk()
            ->assertJsonPath('data.id', $newZone->id);

        $this->assertDatabaseHas('users', [
            'id' => $citizen->id,
            'zone_id' => $newZone->id,
        ]);

        $inactiveZone = $this->createZone('Zona Inactiva');
        $inactiveZone->update(['status' => 'Inactivo']);

        $this->withToken($token)->putJson('/api/v1/citizen/zone', [
            'zone_id' => $inactiveZone->id,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('users', [
            'id' => $citizen->id,
            'zone_id' => $newZone->id,
        ]);
    }

    public function test_citizen_can_view_zone_services_track_trips_and_rate_completed_service_once(): void
    {
        $citizen = $this->createCitizen('ciudadana@example.test', $this->zone);
        $token = $citizen->createToken('test')->plainTextToken;
        $schedule = $this->createSchedule($this->zone);
        $trip = Trip::create([
            'schedule_id' => $schedule->id,
            'status' => Trip::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'finished_at' => now(),
            'start_latitude' => -12.045,
            'start_longitude' => -77.045,
            'finish_latitude' => -12.046,
            'finish_longitude' => -77.046,
        ]);
        $trip->locations()->create([
            'latitude' => -12.045,
            'longitude' => -77.045,
            'recorded_at' => now()->subHour(),
        ]);

        $this->withToken($token)->getJson('/api/v1/citizen/schedules')
            ->assertOk()
            ->assertJsonPath('data.0.id', $schedule->id)
            ->assertJsonPath('data.0.service_zone.name', $this->zone->name);

        $this->withToken($token)->getJson(
            '/api/v1/citizen/schedules?start_date='.today()->toDateString().'&end_date='.today()->toDateString()
        )->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson('/api/v1/citizen/trips')
            ->assertOk()
            ->assertJsonPath('data.0.id', $trip->id);

        $this->withToken($token)->getJson('/api/v1/citizen/trips/'.$trip->id)
            ->assertOk()
            ->assertJsonCount(1, 'data.locations')
            ->assertJsonPath('data.service.vehicle.code', 'MUNI-001');

        $this->withToken($token)->postJson('/api/v1/citizen/trips/'.$trip->id.'/rating', [
            'rating' => 5,
            'comment' => 'Buen servicio, llegó a tiempo.',
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/citizen/trips/'.$trip->id.'/rating', [
            'rating' => 4,
        ])->assertStatus(409);

        $this->assertDatabaseHas('trip_ratings', [
            'trip_id' => $trip->id,
            'user_id' => $citizen->id,
            'rating' => 5,
        ]);
        $this->assertSame(1, TripRating::count());

        $this->withToken($token)->getJson('/api/v1/citizen/trips/'.$trip->id)
            ->assertOk()
            ->assertJsonPath('data.my_rating.rating', 5)
            ->assertJsonPath('data.my_rating.comment', 'Buen servicio, llegó a tiempo.')
            ->assertJsonPath('data.rating_count', 1);
    }

    public function test_citizen_cannot_use_driver_endpoints_or_read_another_zone(): void
    {
        $citizen = $this->createCitizen('otra@example.test', $this->zone);
        $token = $citizen->createToken('test')->plainTextToken;
        $otherZone = $this->createZone('Zona Norte');
        $otherSchedule = $this->createSchedule($otherZone);

        $this->withToken($token)->getJson('/api/v1/schedules')
            ->assertForbidden();

        $this->withToken($token)->getJson('/api/v1/citizen/schedules/'.$otherSchedule->id)
            ->assertNotFound();

    }

    public function test_driver_token_cannot_access_citizen_endpoints(): void
    {
        $schedule = $this->createSchedule($this->zone);
        $driver = Employee::findOrFail($schedule->driver_employee_id);
        $driverToken = $driver->createToken('test')->plainTextToken;

        $this->withToken($driverToken)->getJson('/api/v1/citizen/auth/me')
            ->assertForbidden();
    }

    private function createCitizen(string $email, Zone $zone): User
    {
        return User::create([
            'name' => 'Rosa',
            'surnames' => 'Pérez Soto',
            'dni' => (string) fake()->unique()->numerify('########'),
            'email' => $email,
            'password' => 'clave-segura-123',
            'role' => 'CIUDADANO',
            'status' => true,
            'zone_id' => $zone->id,
        ]);
    }

    private function createZone(string $name): Zone
    {
        return Zone::create([
            'name' => $name,
            'department' => 'Lima',
            'province' => 'Lima',
            'district' => 'Centro',
            'average_waste' => 15,
            'status' => 'Activo',
            'coordinates' => [
                ['latitude' => -12.04, 'longitude' => -77.05],
                ['latitude' => -12.04, 'longitude' => -77.04],
                ['latitude' => -12.05, 'longitude' => -77.04],
                ['latitude' => -12.05, 'longitude' => -77.05],
            ],
        ]);
    }

    private function createSchedule(Zone $zone): Schedule
    {
        $employeeType = EmployeeType::firstOrCreate(['name' => 'Conductor']);
        $driver = Employee::create([
            'employee_type_id' => $employeeType->id,
            'dni' => (string) fake()->unique()->numerify('########'),
            'license' => 'A12345678',
            'names' => 'Juan',
            'last_names' => 'Pérez',
            'birth_date' => '1990-01-01',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'clave-segura-123',
            'address' => 'Municipalidad',
            'status' => 'Activo',
        ]);
        $shift = Shift::firstOrCreate(
            ['name' => 'Turno Mañana'],
            ['start_time' => '06:00:00', 'end_time' => '14:00:00']
        );
        $brand = Brand::firstOrCreate(['name' => 'Municipal']);
        $model = BrandModel::firstOrCreate(['brand_id' => $brand->id, 'name' => 'Recolector']);
        $vehicleType = VehicleType::firstOrCreate(['name' => 'Camión recolector']);
        $color = Color::firstOrCreate(['name' => 'Blanco']);
        $vehicle = Vehicle::firstOrCreate(
            ['code' => 'MUNI-001'],
            [
                'name' => 'Unidad de limpieza',
                'year' => 2025,
                'type_id' => $vehicleType->id,
                'brand_id' => $brand->id,
                'model_id' => $model->id,
                'color_id' => $color->id,
            ]
        );

        return Schedule::create([
            'schedule_date' => today()->toDateString(),
            'status' => Schedule::STATUS_PROGRAMADO,
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_employee_id' => $driver->id,
        ]);
    }
}
