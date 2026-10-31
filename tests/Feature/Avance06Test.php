<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\ChangeReason;
use App\Models\Color;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Avance06Test extends TestCase
{
    use RefreshDatabase;

    public function test_change_reasons_crud_and_dashboard_access(): void
    {
        $this->seed(\Database\Seeders\ChangeReasonSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.change-reasons.index'))->assertOk();
        $this->get(route('admin.change-reasons.create'))->assertOk();

        $this->postJson(route('admin.change-reasons.store'), [
            'name' => 'MOTIVO TEST',
            'description' => 'Descripción de prueba',
        ])->assertOk();

        $reason = ChangeReason::where('name', 'MOTIVO TEST')->firstOrFail();
        $this->putJson(route('admin.change-reasons.update', $reason), [
            'name' => 'MOTIVO TEST ACT',
            'description' => 'Actualizado',
        ])->assertOk();

        $this->get(route('admin.schedules.dashboard'))->assertOk();
        $this->get(route('admin.schedule-changes.index'))->assertOk();
        $this->get(route('admin.schedule-changes.create'))->assertOk();
    }

    public function test_bulk_shift_change_applies_to_schedules(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $morning = Shift::query()->create([
            'name' => 'Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'description' => 'Mañana',
        ]);
        $afternoon = Shift::query()->create([
            'name' => 'Tarde',
            'start_time' => '14:00:00',
            'end_time' => '22:00:00',
            'description' => 'Tarde',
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
        $driverType = EmployeeType::query()->create(['name' => 'Conductor']);
        $driver = Employee::query()->create([
            'employee_type_id' => $driverType->id,
            'dni' => '12345678',
            'license' => 'Q12345678',
            'names' => 'Miguel',
            'last_names' => 'García',
            'birth_date' => '1990-01-01',
            'email' => 'driver-bulk@example.com',
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        Schedule::query()->create([
            'schedule_date' => '2026-10-08',
            'status' => Schedule::STATUS_PROGRAMADO,
            'shift_id' => $morning->id,
            'zone_id' => $zone->id,
            'vehicle_id' => $vehicle->id,
            'driver_employee_id' => $driver->id,
            'weekdays_snapshot' => [1, 3, 5],
        ]);

        $reason = ChangeReason::query()->create(['name' => 'REPROGRAMACIÓN', 'description' => 'Test']);

        $this->postJson(route('admin.schedule-changes.store'), [
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'change_type' => 'Turno',
            'change_reason_id' => $reason->id,
            'reason_detail' => 'Obras',
            'full_description' => 'REPROGRAMACIÓN - Obras',
            'replace_shift_id' => $morning->id,
            'new_shift_id' => $afternoon->id,
        ])->assertOk();

        $this->assertDatabaseHas('schedules', ['shift_id' => $afternoon->id]);
        $this->assertDatabaseHas('schedule_change_records', ['change_type' => 'Turno', 'affected_count' => 1]);
    }
}
