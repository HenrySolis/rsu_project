<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use App\Services\ProgramacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_holidays_crud_and_peru_import(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');

        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2026/PE' => Http::response([
                ['date' => '2026-01-01', 'localName' => 'Año Nuevo', 'name' => "New Year's Day", 'types' => ['Public']],
                ['date' => '2026-11-01', 'localName' => 'Día de Todos los Santos', 'name' => 'All Saints Day', 'types' => ['Public']],
                ['date' => '2026-12-25', 'localName' => 'Navidad', 'name' => 'Christmas Day', 'types' => ['Public']],
            ], 200),
        ]);

        $this->get(route('admin.holidays.index'))->assertOk();
        $this->get(route('admin.holidays.create'))->assertOk();

        $this->post(route('admin.holidays.load-peru'), ['year' => 2026])->assertOk();

        $holiday = Holiday::query()->whereDate('holiday_date', '2026-11-01')->firstOrFail();
        $this->get(route('admin.holidays.edit', $holiday))->assertOk();

        $this->patch(route('admin.holidays.toggle-status', $holiday))
            ->assertOk()
            ->assertJsonPath('holiday.status', 'Inactivo');

        $this->patch(route('admin.holidays.toggle-status', $holiday->fresh()))
            ->assertOk()
            ->assertJsonPath('holiday.status', 'Activo');

        $this->post(route('admin.holidays.store'), [
            'holiday_date' => '2026-03-15',
            'description' => 'Feriado local de prueba',
            'status' => 'Activo',
        ])->assertOk();
        $this->assertSame(4, Holiday::whereYear('holiday_date', 2026)->count());
        $this->assertSame('peru_api', Holiday::query()->whereDate('holiday_date', '2026-11-01')->value('source'));

        $customHoliday = Holiday::query()->whereDate('holiday_date', '2026-03-15')->firstOrFail();
        $this->delete(route('admin.holidays.destroy', $customHoliday))->assertOk();
    }

    public function test_load_peru_falls_back_to_local_catalog_when_api_fails(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');

        Http::fake([
            'date.nager.at/*' => Http::response([], 500),
        ]);

        $this->post(route('admin.holidays.load-peru'), ['year' => 2026])->assertOk();
        $this->assertSame(5, Holiday::whereYear('holiday_date', 2026)->count());
        $this->assertSame('peru_fallback', Holiday::query()->whereDate('holiday_date', '2026-07-28')->value('source'));
    }

    public function test_programacion_service_blocks_holidays_and_weekends(): void
    {
        Holiday::create([
            'holiday_date' => '2026-10-08',
            'description' => 'Combate de Angamos',
            'status' => 'Activo',
            'source' => 'manual',
        ]);

        $service = app(ProgramacionService::class);
        $holiday = Carbon::parse('2026-10-08');
        $saturday = Carbon::parse('2026-10-10');
        $working = Carbon::parse('2026-10-09');

        $this->assertFalse($service->canScheduleOn($holiday));
        $this->assertSame('La fecha está registrada como feriado activo.', $service->reasonIfBlocked($holiday));
        $this->assertFalse($service->canScheduleOn($saturday));
        $this->assertTrue($service->canScheduleOn($working));
        $this->assertSame(1, $service->schedulableDatesBetween($working, $working)->count());
    }
}
