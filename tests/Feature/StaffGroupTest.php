<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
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

class StaffGroupTest extends TestCase
{
    use RefreshDatabase;

    private function seedDependencies(): array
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
            'email' => 'driver@example.com',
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
            'email' => 'helper@example.com',
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        $helperTwo = Employee::query()->create([
            'employee_type_id' => $helperType->id,
            'dni' => '87654322',
            'names' => 'Luis',
            'last_names' => 'Torres',
            'birth_date' => '1993-03-03',
            'email' => 'helper2@example.com',
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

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
            'district' => 'José Leonardo Ortiz',
            'description' => 'Zona de prueba',
            'average_waste' => 120.50,
            'status' => 'Activo',
            'coordinates' => [[-6.77, -79.84], [-6.78, -79.83]],
        ]);

        $vehicleType = VehicleType::query()->create(['name' => 'Compactador']);
        $brand = Brand::query()->create(['name' => 'Marca Test']);
        $brandModel = BrandModel::query()->create(['brand_id' => $brand->id, 'name' => 'Modelo Test']);
        $color = Color::query()->create(['name' => 'Blanco', 'hex' => '#FFFFFF']);

        $vehicle = Vehicle::query()->create([
            'code' => 'CLO-004',
            'name' => 'Compactador 004',
            'year' => 2020,
            'load_capacity' => 10,
            'fuel_capacity' => 100,
            'compact_capacity' => 5,
            'occupant_capacity' => 3,
            'description' => 'Vehículo de prueba',
            'type_id' => $vehicleType->id,
            'brand_id' => $brand->id,
            'model_id' => $brandModel->id,
            'color_id' => $color->id,
        ]);

        return compact('shift', 'zone', 'vehicle', 'driver', 'helper', 'helperTwo');
    }

    public function test_staff_groups_crud_and_status_toggle(): void
    {
        $deps = $this->seedDependencies();
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');

        $this->get(route('admin.staff-groups.index'))->assertOk();
        $this->get(route('admin.staff-groups.create'))->assertOk();

        $this->post(route('admin.staff-groups.store'), [
            'name' => 'GRUPO A',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [1, 3, 5],
            'status' => 'Activo',
        ])->assertOk()->assertJsonPath('group.name', 'GRUPO A');

        $group = StaffGroup::query()->where('name', 'GRUPO A')->firstOrFail();
        $this->assertCount(2, $group->helpers);

        $this->get(route('admin.staff-groups.edit', $group))->assertOk();

        $this->put(route('admin.staff-groups.update', $group), [
            'name' => 'GRUPO A ACTUALIZADO',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [2, 4],
            'status' => 'Activo',
        ])->assertOk()->assertJsonPath('group.name', 'GRUPO A ACTUALIZADO');

        $this->patch(route('admin.staff-groups.toggle-status', $group->fresh()))
            ->assertOk()
            ->assertJsonPath('group.status', 'Inactivo');

        $this->delete(route('admin.staff-groups.destroy', $group->fresh()))
            ->assertOk();

        $this->assertDatabaseMissing('staff_groups', ['id' => $group->id]);
    }

    public function test_empty_helper_slots_are_filtered_and_missing_helpers_return_single_message(): void
    {
        $deps = $this->seedDependencies();
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');

        $this->post(route('admin.staff-groups.store'), [
            'name' => 'GRUPO INCOMPLETO',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, '', null],
            'weekdays' => [1, 3],
            'status' => 'Activo',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('helper_ids')
            ->assertJsonMissingValidationErrors(['helper_ids.1', 'helper_ids.2'])
            ->assertJsonPath('errors.helper_ids.0', 'Falta asignar 1 ayudante para completar la capacidad del vehículo.');
    }

    public function test_active_group_conflict_blocks_activation_and_allows_inactive_creation(): void
    {
        $deps = $this->seedDependencies();
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');

        $this->post(route('admin.staff-groups.store'), [
            'name' => 'GRUPO PRINCIPAL',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [1, 3, 5],
            'status' => 'Activo',
        ])->assertOk();

        $this->post(route('admin.staff-groups.store'), [
            'name' => 'GRUPO CONFLICTO',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [3, 6],
            'status' => 'Activo',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('conflict.can_save_as_inactive', true)
            ->assertJsonPath('conflict.items.0.group_name', 'GRUPO PRINCIPAL');

        $this->post(route('admin.staff-groups.store'), [
            'name' => 'GRUPO CONFLICTO',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [3, 6],
            'status' => 'Inactivo',
        ])->assertOk();

        $inactiveGroup = StaffGroup::query()->where('name', 'GRUPO CONFLICTO')->firstOrFail();

        $this->patch(route('admin.staff-groups.toggle-status', $inactiveGroup))
            ->assertUnprocessable()
            ->assertJsonPath('conflict.can_save_as_inactive', false);

        $this->put(route('admin.staff-groups.update', $inactiveGroup), [
            'name' => 'GRUPO CONFLICTO',
            'shift_id' => $deps['shift']->id,
            'zone_id' => $deps['zone']->id,
            'vehicle_id' => $deps['vehicle']->id,
            'driver_employee_id' => $deps['driver']->id,
            'helper_ids' => [$deps['helper']->id, $deps['helperTwo']->id],
            'weekdays' => [3, 6],
            'status' => 'Activo',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('conflict.can_save_as_inactive', false);
    }
}
