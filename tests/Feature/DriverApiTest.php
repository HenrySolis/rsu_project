<?php

namespace Tests\Feature;

use App\Models\Attendance;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverApiTest extends TestCase
{
    use RefreshDatabase;

    private Employee $driver;

    private Employee $helper;

    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfDay());

        $driverType = EmployeeType::create(['name' => 'Conductor']);
        $helperType = EmployeeType::create(['name' => 'Auxiliar']);
        $this->driver = $this->createEmployee($driverType, 'conductor@municipalidad.gob.pe');
        $this->helper = $this->createEmployee($helperType, 'auxiliar@municipalidad.gob.pe');
        $this->schedule = $this->createSchedule($this->driver, [$this->helper]);
    }

    public function test_conductor_can_sign_in_and_sign_out_with_a_personal_access_token(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->driver->email,
            'password' => 'password-seguro',
            'device_name' => 'Android municipal',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('employee.employee_type', 'Conductor');

        $token = $response->json('access_token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $this->driver->id);

        $this->withToken($token)->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_employees_and_non_drivers_cannot_sign_in(): void
    {
        $token = $this->loginAsDriver();
        $this->driver->update(['status' => 'Inactivo']);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertForbidden();

        $this->postJson('/api/v1/auth/login', [
            'email' => $this->driver->email,
            'password' => 'password-seguro',
        ])->assertUnauthorized();

        $this->driver->update(['status' => 'Activo']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $this->helper->email,
            'password' => 'password-seguro',
        ])->assertUnauthorized();
    }

    public function test_conductor_can_review_schedule_validate_attendance_and_complete_a_tracked_trip(): void
    {
        $token = $this->loginAsDriver();

        $this->withToken($token)->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->schedule->id);

        $this->withToken($token)->getJson('/api/v1/schedules/today')
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->schedule->id)
            ->assertJsonPath('data.0.service_zone.district', 'Centro');

        $this->withToken($token)->getJson('/api/v1/schedules/'.$this->schedule->id)
            ->assertOk()
            ->assertJsonPath('data.vehicle.code', 'MUNI-001');

        $this->withToken($token)->postJson('/api/v1/schedules/'.$this->schedule->id.'/attendance', [
            'attendance' => [
                ['employee_id' => $this->driver->id, 'status' => 'Presente'],
                ['employee_id' => $this->helper->id, 'status' => 'Presente'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.1.status', 'Presente');

        $this->assertSame(2, Attendance::where('schedule_id', $this->schedule->id)->count());

        $started = $this->withToken($token)->postJson('/api/v1/schedules/'.$this->schedule->id.'/trips', [
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'accuracy_meters' => 8.5,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'in_progress');

        $tripId = $started->json('data.id');

        $this->withToken($token)->getJson('/api/v1/trips/current')
            ->assertOk()
            ->assertJsonPath('data.id', $tripId);

        $this->travelTo(now()->addMinute());
        $this->withToken($token)->postJson('/api/v1/trips/'.$tripId.'/locations', [
            'latitude' => -12.0470,
            'longitude' => -77.0435,
            'recorded_at' => now()->toIso8601String(),
        ])->assertCreated();

        $this->travelTo(now()->addMinute());
        $this->withToken($token)->postJson('/api/v1/trips/'.$tripId.'/finish', [
            'latitude' => -12.0480,
            'longitude' => -77.0440,
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.location_count', 3)
            ->assertJsonPath('data.track.type', 'LineString')
            ->assertJsonPath('data.track.coordinates.0.0', -77.0428);

        $this->withToken($token)->getJson('/api/v1/trips')
            ->assertOk()
            ->assertJsonPath('data.0.id', $tripId)
            ->assertJsonPath('data.0.location_count', 3);

        $this->withToken($token)->getJson('/api/v1/trips/'.$tripId)
            ->assertOk()
            ->assertJsonCount(3, 'data.locations');

        $this->withToken($token)->postJson('/api/v1/trips/'.$tripId.'/locations', [
            'latitude' => -12.0485,
            'longitude' => -77.0445,
        ])->assertNotFound();

        $this->withToken($token)->postJson('/api/v1/schedules/'.$this->schedule->id.'/trips', [
            'latitude' => -12.0464,
            'longitude' => -77.0428,
        ])->assertStatus(409);
    }

    public function test_conductor_cannot_start_a_trip_before_registering_the_whole_crew(): void
    {
        $this->withToken($this->loginAsDriver())
            ->postJson('/api/v1/schedules/'.$this->schedule->id.'/trips', [
                'latitude' => -12.0464,
                'longitude' => -77.0428,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Registre la asistencia completa de la cuadrilla antes de iniciar el recorrido.');
    }

    public function test_conductor_cannot_save_attendance_when_any_crew_member_is_absent(): void
    {
        $this->withToken($this->loginAsDriver())
            ->postJson('/api/v1/schedules/'.$this->schedule->id.'/attendance', [
                'attendance' => [
                    ['employee_id' => $this->driver->id, 'status' => 'Presente'],
                    ['employee_id' => $this->helper->id, 'status' => 'Ausente'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.attendance.0',
                'Solo se puede guardar la asistencia si todos los integrantes están presentes.'
            );

        $this->assertSame(0, Attendance::where('schedule_id', $this->schedule->id)->count());
    }

    public function test_a_driver_marked_absent_cannot_start_a_trip(): void
    {
        $token = $this->loginAsDriver();

        foreach ([
            [$this->driver, 'Presente'],
            [$this->helper, 'Ausente'],
        ] as [$employee, $status]) {
            Attendance::create([
                'employee_id' => $employee->id,
                'schedule_id' => $this->schedule->id,
                'date' => today()->toDateString(),
                'time' => now()->format('H:i:s'),
                'shift' => 'Turno Mañana',
                'type' => 'Entrada',
                'status' => $status,
            ]);
        }

        $this->withToken($token)->postJson('/api/v1/schedules/'.$this->schedule->id.'/trips', [
            'latitude' => -12.0464,
            'longitude' => -77.0428,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Todos los integrantes de la cuadrilla deben figurar presentes para iniciar el recorrido.');
    }

    public function test_conductor_cannot_access_another_drivers_schedule_or_trip(): void
    {
        $otherDriver = $this->createEmployee(
            EmployeeType::where('name', 'Conductor')->firstOrFail(),
            'otro.conductor@municipalidad.gob.pe'
        );
        $otherSchedule = $this->createSchedule($otherDriver);

        $this->withToken($this->loginAsDriver())
            ->getJson('/api/v1/schedules/'.$otherSchedule->id)
            ->assertNotFound();
    }

    private function loginAsDriver(): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $this->driver->email,
            'password' => 'password-seguro',
        ])->assertOk()->json('access_token');
    }

    private function createEmployee(EmployeeType $type, string $email): Employee
    {
        return Employee::create([
            'employee_type_id' => $type->id,
            'dni' => (string) fake()->unique()->numerify('########'),
            'license' => $type->name === 'Conductor' ? 'A12345678' : null,
            'names' => fake()->firstName(),
            'last_names' => fake()->lastName(),
            'birth_date' => '1990-01-01',
            'email' => $email,
            'password' => Hash::make('password-seguro'),
            'address' => 'Municipalidad',
            'status' => 'Activo',
        ]);
    }

    private function createSchedule(Employee $driver, array $helpers = []): Schedule
    {
        $shift = Shift::firstOrCreate(
            ['name' => 'Turno Mañana'],
            ['start_time' => '06:00:00', 'end_time' => '14:00:00']
        );
        $zone = Zone::firstOrCreate(
            ['name' => 'Zona Centro'],
            [
                'department' => 'Lima',
                'province' => 'Lima',
                'district' => 'Centro',
                'average_waste' => 15,
                'coordinates' => json_encode([['latitude' => -12.04, 'longitude' => -77.04]]),
            ]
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

        $schedule = Schedule::create([
            'schedule_date' => today()->toDateString(),
            'status' => Schedule::STATUS_PROGRAMADO,
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_employee_id' => $driver->id,
        ]);
        $schedule->helpers()->sync(collect($helpers)->pluck('id')->all());

        return $schedule;
    }
}
