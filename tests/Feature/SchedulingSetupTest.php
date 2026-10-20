<?php

namespace Tests\Feature;

use App\Models\Shift;
use App\Models\UbigeoDepartment;
use App\Models\UbigeoDistrict;
use App\Models\UbigeoProvince;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulingSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_shifts_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $this->get(route('admin.shifts.index'))->assertOk();
        $this->get(route('admin.shifts.create'))->assertOk();

        $this->post(route('admin.shifts.store'), [
            'name' => 'Turno Noche',
            'start_time' => '22:00',
            'end_time' => '06:00',
            'description' => 'Turno nocturno',
        ])->assertOk()->assertJsonPath('shift.start_time', '22:00');

        $shift = Shift::firstOrFail();
        $this->get(route('admin.shifts.edit', $shift))->assertOk();
        $this->put(route('admin.shifts.update', $shift), [
            'name' => 'Turno Madrugada',
            'start_time' => '23:00',
            'end_time' => '07:00',
            'description' => 'Horario actualizado',
        ])->assertOk();

        $shift = $shift->fresh();
        $this->assertSame('Turno Madrugada', $shift->name);
        $this->assertSame('23:00', substr($shift->start_time, 0, 5));
        $this->assertSame('07:00', substr($shift->end_time, 0, 5));

        $this->delete(route('admin.shifts.destroy', $shift))->assertOk();
        $this->assertDatabaseMissing('shifts', ['id' => $shift->id]);
    }

    public function test_zone_requires_three_distinct_coordinates_and_persists_polygon(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $this->get(route('admin.zones.index'))->assertOk();
        $this->get(route('admin.zones.create'))->assertOk();
        $location = $this->createUbigeoLocation();

        $this->get(route('admin.ubigeo.departments'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Lambayeque');
        $this->get(route('admin.ubigeo.provinces', $location['department']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Chiclayo');
        $this->get(route('admin.ubigeo.districts', $location['province']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jose Leonardo Ortiz');

        $zoneData = [
            'name' => 'Zona Centro',
            'department_id' => $location['department'],
            'province_id' => $location['province'],
            'district_id' => $location['district'],
            'description' => 'Sector centro',
            'average_waste' => 150.50,
            'status' => 'Activo',
            'coordinates' => [
                ['latitude' => -6.7600, 'longitude' => -79.8400],
                ['latitude' => -6.7650, 'longitude' => -79.8300],
                ['latitude' => -6.7700, 'longitude' => -79.8450],
            ],
        ];

        $this->post(route('admin.zones.store'), $zoneData)->assertOk();
        $zone = Zone::firstOrFail();
        $this->assertCount(3, $zone->coordinates);
        $this->get(route('admin.zones.edit', $zone))->assertOk();

        $this->get(route('admin.zones.show', $zone), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('zone.name', 'Zona Centro')
            ->assertJsonCount(3, 'zone.coordinates');

        $this->get(route('admin.zones.map'))->assertOk();
    }

    public function test_zone_rejects_missing_or_invalid_perimeter_points(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $location = $this->createUbigeoLocation();

        $this->post(route('admin.zones.store'), [
            'name' => 'Zona sin puntos',
            'department_id' => $location['department'],
            'province_id' => $location['province'],
            'district_id' => $location['district'],
            'average_waste' => 10,
            'status' => 'Activo',
            'coordinates' => [
                ['latitude' => -6.7, 'longitude' => -79.8],
                ['latitude' => -6.7, 'longitude' => -79.8],
                ['latitude' => -6.7, 'longitude' => -79.8],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('coordinates');

        $this->assertDatabaseCount('zones', 0);
    }

    public function test_zone_rejects_a_district_outside_the_selected_department_and_province(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $selected = $this->createUbigeoLocation();

        $otherDepartment = UbigeoDepartment::create(['name' => 'Piura', 'code' => '20']);
        $otherProvince = UbigeoProvince::create([
            'name' => 'Piura',
            'code' => '2001',
            'department_id' => $otherDepartment->id,
        ]);
        $otherDistrict = UbigeoDistrict::create([
            'name' => 'Castilla',
            'code' => '200104',
            'province_id' => $otherProvince->id,
            'department_id' => $otherDepartment->id,
        ]);

        $this->post(route('admin.zones.store'), [
            'name' => 'Zona con UBIGEO mezclado',
            'department_id' => $selected['department'],
            'province_id' => $selected['province'],
            'district_id' => $otherDistrict->id,
            'average_waste' => 10,
            'status' => 'Activo',
            'coordinates' => [
                ['latitude' => -6.7, 'longitude' => -79.8],
                ['latitude' => -6.71, 'longitude' => -79.8],
                ['latitude' => -6.7, 'longitude' => -79.81],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('district_id');

        $this->assertDatabaseCount('zones', 0);
    }

    private function createUbigeoLocation(): array
    {
        $department = UbigeoDepartment::create(['name' => 'Lambayeque', 'code' => '14']);
        $province = UbigeoProvince::create([
            'name' => 'Chiclayo',
            'code' => '1401',
            'department_id' => $department->id,
        ]);
        $district = UbigeoDistrict::create([
            'name' => 'Jose Leonardo Ortiz',
            'code' => '140113',
            'province_id' => $province->id,
            'department_id' => $department->id,
        ]);

        return [
            'department' => $department->id,
            'province' => $province->id,
            'district' => $district->id,
        ];
    }
}
