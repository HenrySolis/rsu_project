<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\ChangeReason;
use App\Models\Color;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\StaffGroup;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Avance05Test extends TestCase
{
    use RefreshDatabase;

    private function actingAsScheduler(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->syncPermissions(['scheduling.view', 'scheduling.create', 'scheduling.edit', 'employeegroups.view']);

        $this->actingAs($user);
    }

    private function makeEmployee(EmployeeType $type, string $dni, string $email): Employee
    {
        $employee = Employee::query()->create([
            'employee_type_id' => $type->id,
            'dni' => $dni,
            'license' => $type->name === 'Conductor' ? 'Q'.$dni : null,
            'names' => 'Nombre'.$dni,
            'last_names' => 'Apellido'.$dni,
            'birth_date' => '1990-01-01',
            'email' => $email,
            'password' => bcrypt('secret'),
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        Contract::query()->create([
            'employee_id' => $employee->id,
            'type' => 'Permanente',
            'start_date' => '2020-01-01',
            'end_date' => null,
            'salary' => 1500,
            'is_active' => true,
        ]);

        return $employee;
    }

    /** @return array<string, mixed> */
    private function seedGroup(): array
    {
        $conductor = EmployeeType::query()->create(['name' => 'Conductor']);
        $ayudante = EmployeeType::query()->create(['name' => 'Ayudante']);

        $driver = $this->makeEmployee($conductor, '11111111', 'd1@example.com');
        $helper = $this->makeEmployee($ayudante, '22222222', 'h1@example.com');
        $spareDriver = $this->makeEmployee($conductor, '33333333', 'd2@example.com');
        $spareHelper = $this->makeEmployee($ayudante, '44444444', 'h2@example.com');

        $morning = Shift::query()->create(['name' => 'Mañana', 'start_time' => '06:00:00', 'end_time' => '14:00:00', 'description' => 'M']);
        $afternoon = Shift::query()->create(['name' => 'Tarde', 'start_time' => '14:00:00', 'end_time' => '22:00:00', 'description' => 'T']);

        $zone = Zone::query()->create([
            'name' => 'Zona Norte', 'department' => 'Lambayeque', 'province' => 'Chiclayo', 'district' => 'JLO',
            'description' => 'Zona', 'average_waste' => 100, 'status' => 'Activo', 'coordinates' => [[-6.77, -79.84]],
        ]);

        $type = VehicleType::query()->create(['name' => 'Compactador']);
        $brand = Brand::query()->create(['name' => 'Marca']);
        $model = BrandModel::query()->create(['brand_id' => $brand->id, 'name' => 'Modelo']);
        $color = Color::query()->create(['name' => 'Blanco', 'hex' => '#FFFFFF']);
        $makeVehicle = fn (string $code) => Vehicle::query()->create([
            'code' => $code, 'name' => 'Vehículo '.$code, 'year' => 2022, 'load_capacity' => 10, 'fuel_capacity' => 100,
            'compact_capacity' => 5, 'occupant_capacity' => 2, 'description' => 'V',
            'type_id' => $type->id, 'brand_id' => $brand->id, 'model_id' => $model->id, 'color_id' => $color->id,
        ]);
        $vehicle = $makeVehicle('CLO-001');
        $spareVehicle = $makeVehicle('CLO-002');

        $group = StaffGroup::query()->create([
            'name' => 'Grupo Norte', 'shift_id' => $morning->id, 'zone_id' => $zone->id, 'vehicle_id' => $vehicle->id,
            'driver_employee_id' => $driver->id, 'weekdays' => [1, 2, 3, 4, 5], 'status' => 'Activo',
        ]);
        $group->helpers()->sync([$helper->id]);

        return compact('group', 'driver', 'helper', 'spareDriver', 'spareHelper', 'morning', 'afternoon', 'zone', 'vehicle', 'spareVehicle');
    }

    private function payload(array $d, string $start, string $end, ?int $driverId = null, ?array $helperIds = null): array
    {
        return [
            'start_date' => $start,
            'end_date' => $end,
            'groups' => [[
                'staff_group_id' => $d['group']->id,
                'driver_employee_id' => $driverId ?? $d['driver']->id,
                'helper_ids' => $helperIds ?? [$d['helper']->id],
            ]],
        ];
    }

    public function test_bulk_page_lists_groups_and_holidays_in_range(): void
    {
        $d = $this->seedGroup();
        Holiday::query()->create(['holiday_date' => '2027-03-03', 'description' => 'Feriado prueba', 'status' => 'Activo', 'source' => 'manual']);
        $this->actingAsScheduler();

        $this->get(route('admin.schedules.bulk'))->assertOk()->assertSee('Programación Masiva');

        $this->getJson(route('admin.schedules.bulk.groups', ['start_date' => '2027-03-01', 'end_date' => '2027-03-05', 'shift_id' => $d['morning']->id]))
            ->assertOk()
            ->assertJsonPath('groups.0.name', 'Grupo Norte')
            ->assertJsonPath('groups.0.dates_count', 4)
            ->assertJsonPath('holidays.0.description', 'Feriado prueba');

        $this->getJson(route('admin.schedules.bulk.groups', ['start_date' => '2027-03-01', 'end_date' => '2027-03-05', 'shift_id' => $d['afternoon']->id]))
            ->assertOk()
            ->assertJsonCount(0, 'groups');
    }

    public function test_bulk_store_creates_schedules_skipping_holidays_and_logs_history(): void
    {
        $d = $this->seedGroup();
        Holiday::query()->create(['holiday_date' => '2027-03-03', 'description' => 'Feriado', 'status' => 'Activo', 'source' => 'manual']);
        $this->actingAsScheduler();

        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2027-03-01', '2027-03-05'))
            ->assertOk()
            ->assertJsonPath('count', 4);

        $this->assertDatabaseCount('schedules', 4);
        $this->assertDatabaseMissing('schedules', ['schedule_date' => '2027-03-03 00:00:00', 'staff_group_id' => $d['group']->id]);
        $this->assertDatabaseHas('schedule_change_logs', ['action' => 'bulk_created']);

        $this->get(route('admin.staff-groups.show', $d['group']))
            ->assertOk()
            ->assertSee('Programación masiva');
    }

    public function test_bulk_reports_inconsistencies_and_does_not_save(): void
    {
        $d = $this->seedGroup();
        $this->actingAsScheduler();

        // Conductor sin contrato vigente en el rango
        Contract::query()->where('employee_id', $d['driver']->id)->update(['end_date' => '2026-12-31']);

        $this->postJson(route('admin.schedules.bulk.validate'), $this->payload($d, '2027-03-01', '2027-03-05'))
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('results.0.status', 'error');

        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2027-03-01', '2027-03-05'))
            ->assertStatus(422);

        $this->assertDatabaseCount('schedules', 0);

        // Cambiando el conductor por uno disponible, ya se puede generar.
        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2027-03-01', '2027-03-05', $d['spareDriver']->id))
            ->assertOk();
        $this->assertDatabaseCount('schedules', 5);
    }

    public function test_modify_schedule_requires_reason_and_sets_status_reprogramado(): void
    {
        $d = $this->seedGroup();
        $this->actingAsScheduler();
        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2027-03-01', '2027-03-01'))->assertOk();
        $schedule = Schedule::query()->firstOrFail();
        $reason = ChangeReason::query()->create(['name' => 'IMPREVISTOS', 'description' => 'Test']);

        $this->get(route('admin.schedules.modify', $schedule))->assertOk()->assertSee('Motivo del cambio');

        $base = [
            'shift_id' => $d['afternoon']->id,
            'vehicle_id' => $d['spareVehicle']->id,
            'driver_employee_id' => $d['spareDriver']->id,
            'helper_ids' => [$d['spareHelper']->id],
        ];

        // Sin motivo no se puede guardar
        $this->putJson(route('admin.schedules.modify.update', $schedule), $base)->assertStatus(422);

        // Sin cambios tampoco
        $this->putJson(route('admin.schedules.modify.update', $schedule), [
            'shift_id' => $d['morning']->id,
            'vehicle_id' => $d['vehicle']->id,
            'driver_employee_id' => $d['driver']->id,
            'helper_ids' => [$d['helper']->id],
            'change_reason_id' => $reason->id,
        ])->assertStatus(422);

        $this->putJson(route('admin.schedules.modify.update', $schedule), $base + [
            'change_reason_id' => $reason->id,
            'reason_detail' => 'Falla mecánica',
        ])->assertOk()->assertJsonPath('status', 'Reprogramado');

        $schedule->refresh();
        $this->assertSame(Schedule::STATUS_REPROGRAMADO, $schedule->status);
        $this->assertSame($d['afternoon']->id, $schedule->shift_id);
        $this->assertSame($d['spareVehicle']->id, $schedule->vehicle_id);
        $this->assertSame($d['spareDriver']->id, $schedule->driver_employee_id);
        $this->assertDatabaseHas('schedule_change_logs', [
            'schedule_id' => $schedule->id,
            'action' => 'rescheduled',
            'change_reason_id' => $reason->id,
            'reason_detail' => 'Falla mecánica',
        ]);

        // Detalles del grupo muestra el cambio individual con su motivo
        $this->get(route('admin.staff-groups.show', $d['group']))
            ->assertOk()
            ->assertSee('IMPREVISTOS')
            ->assertSee('Falla mecánica');
    }

    public function test_reprogramado_schedule_still_blocks_staff_and_can_be_modified_again(): void
    {
        $d = $this->seedGroup();
        $this->actingAsScheduler();
        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2027-03-01', '2027-03-01'))->assertOk();
        $schedule = Schedule::query()->firstOrFail();
        $schedule->update(['status' => Schedule::STATUS_REPROGRAMADO]);

        // El personal de una programación reprogramada sigue ocupado ese día.
        $this->postJson(route('admin.schedules.bulk.validate'), $this->payload($d, '2027-03-01', '2027-03-01'))
            ->assertOk()
            ->assertJsonPath('ok', false);

        $this->get(route('admin.schedules.modify', $schedule))->assertOk();
    }

    public function test_bulk_schedules_saturday_and_sunday_and_groups_duplicate_helper_errors(): void
    {
        $d = $this->seedGroup();
        $d['group']->update(['weekdays' => [6, 7]]);
        $this->actingAsScheduler();

        // Del 06/12/2026 (domingo) al 19/12/2026 (sábado) hay 2 sábados y 2 domingos = 4 días
        $this->getJson(route('admin.schedules.bulk.groups', [
            'start_date' => '2026-12-06',
            'end_date' => '2026-12-19',
        ]))
            ->assertOk()
            ->assertJsonPath('groups.0.dates_count', 4);

        $this->postJson(route('admin.schedules.bulk.store'), $this->payload($d, '2026-12-06', '2026-12-19'))
            ->assertOk()
            ->assertJsonPath('count', 4);

        // Ayudante repetido en el mismo grupo: se reporta agrupado una sola vez
        $this->postJson(route('admin.schedules.bulk.validate'), [
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-27',
            'groups' => [[
                'staff_group_id' => $d['group']->id,
                'driver_employee_id' => $d['driver']->id,
                'helper_ids' => [$d['helper']->id, $d['helper']->id],
            ]],
        ])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('results.0.status', 'error')
            ->assertJsonCount(1, 'results.0.errors')
            ->assertJsonPath('results.0.errors.0.message', 'No repita ayudantes dentro del grupo.');
    }
}
