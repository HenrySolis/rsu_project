<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $shifts = [
            [
                'name' => 'Mañana',
                'start_time' => '06:00:00',
                'end_time' => '14:00:00',
                'description' => 'Turno operativo de mañana (06:00 a 14:00).',
            ],
            [
                'name' => 'Tarde',
                'start_time' => '14:00:00',
                'end_time' => '22:00:00',
                'description' => 'Turno operativo de tarde (14:00 a 22:00).',
            ],
            [
                'name' => 'Noche',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'description' => 'Turno operativo nocturno (22:00 a 06:00 del día siguiente).',
            ],
        ];

        foreach ($shifts as $shift) {
            Shift::firstOrCreate(
                ['name' => $shift['name']],
                [
                    'start_time' => $shift['start_time'],
                    'end_time' => $shift['end_time'],
                    'description' => $shift['description'],
                ]
            );
        }
    }
}
