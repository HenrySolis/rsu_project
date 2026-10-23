<?php

namespace Database\Seeders;

use App\Services\HolidayCalendar;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $calendar = app(HolidayCalendar::class);

        foreach ([now()->year - 1, now()->year, now()->year + 1] as $year) {
            try {
                $calendar->importPeruHolidays($year);
            } catch (\InvalidArgumentException) {
                // Año sin catálogo configurado.
            }
        }
    }
}
