<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Shift;
use App\Models\StaffGroup;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function seedSchedulingContext(): array
    {
        $conductorType = EmployeeType::query()->create(['name' => 'Conductor']);
        $helperType = EmployeeType::query()->create(['name' => 'Ayudante']);

        $driver = Employee::query()->create([
            'employee_type_id' => $conductorType->id,
            'dni' => '12345678',
            'license' => 'Q12345678',
            'names' => 'Miguel',
            'last_names' => 'García',
            'birth_date' => '1990-01-01',
            'email' => 'driver-schedule@example.com',
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        $helper = Employee::query()->create([
            'employee_type_id' => $helperType->id,
            'dni' => '87654321',
            'names' => 'Juan',
            'last_names' => 'Martinez',
            'birth_date' => '1992-02-02',
            'email' => 'helper-schedule@example.com',
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        foreach ([$driver, $helper] as $employee) {
            Contract::query()->create([
                'employee_id' => $employee->id,
                'type' => 'Permanente',
                'start_date' => '2020-01-01',
                'end_date' => null,
                'salary' => 1500,
                'is_active' => true,
            ]);
        }

        $shift = Shift::query()->create([
            'name' => 'Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'description' => 'Turno mañana',
        ]);

        $zone = Zone::query()->create([
            'name' => 'Zona Norte',
            'department' => 'Lambayeque',
            'province' => 'Chiclayo',
            'district' => 'JLO',
            'description' => 'Zona',
            'average_waste' => 100,
            'status' => 'Activo',
            'coordinates' => [[-6.77, -79.84]],
        ]);

        $vehicleType = VehicleType::query()->create(['name' => 'Compactador']);
        $brand = Brand::query()->create(['name' => 'Marca']);
        $brandModel = BrandModel::query()->create(['brand_id' => $brand->id, 'name' => 'Modelo']);
        $color = Color::query()->create(['name' => 'Blanco', 'hex' => '#FFFFFF']);

        $vehicle = Vehicle::query()->create([
            'code' => 'CLO-004',
            'name' => 'Vehículo 03',
            'year' => 2022,
            'load_capacity' => 10,
            'fuel_capacity' => 100,
            'compact_capacity' => 5,
            'occupant_capacity' => 3,
            'description' => 'Vehículo',
            'type_id' => $vehicleType->id,
            'brand_id' => $brand->id,
            'model_id' => $brandModel->id,
            'color_id' => $color->id,
        ]);

        $group = StaffGroup::query()->create([
            'name' => 'Grupo A',
            'shift_id' => $shift->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_employee_id' => $driver->id,
            'weekdays' => [1, 3, 5],
            'status' => 'Activo',
        ]);
        $group->helpers()->sync([$helper->id]);

        return compact('group', 'driver', 'helper', 'shift', 'zone', 'vehicle');
    }

    public function test_schedule_validate_and_store(): void
    {
        $ctx = $this->seedSchedulingContext();
        $this->actingAs(User::factory()->create());

        $payload = [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-15',
            'staff_group_id' => $ctx['group']->id,
            'shift_id' => $ctx['shift']->id,
            'zone_id' => $ctx['zone']->id,
            'vehicle_id' => $ctx['vehicle']->id,
            'driver_employee_id' => $ctx['driver']->id,
            'helper_ids' => [$ctx['helper']->id],
            'weekdays' => [1, 3, 5],
            'observations' => 'Programación de prueba',
        ];

        $this->postJson(route('admin.schedules.validate-availability'), $payload)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->postJson(route('admin.schedules.store'), $payload)
            ->assertOk()
            ->assertJsonStructure(['count', 'batch_uuid']);

        $this->get(route('admin.schedules.index'))->assertOk();
    }
}
