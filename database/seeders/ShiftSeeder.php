<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            ['Madrugada', '00:00', '06:00', 'Turno madrugada'],
            ['Mañana', '06:00', '14:00', 'Turno mañana'],
            ['Tarde', '14:00', '22:00', 'Turno tarde'],
            ['Noche', '22:00', '06:00', 'Turno noche'],
        ];

        foreach ($shifts as [$name, $start, $end, $description]) {
            Shift::updateOrCreate(['name' => $name], [
                'start_time' => $start, 'end_time' => $end, 'description' => $description,
            ]);
        }
    }
}
