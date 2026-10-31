<?php

namespace Database\Seeders;

use App\Models\ChangeReason;
use Illuminate\Database\Seeder;

class ChangeReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            ['name' => 'IMPREVISTOS', 'description' => 'Situaciones imprevistas operativas.'],
            ['name' => 'REPROGRAMACIÓN', 'description' => 'Reprogramación planificada de servicios.'],
            ['name' => 'OTRO MOTIVOS', 'description' => 'Otros motivos no clasificados.'],
        ];

        foreach ($reasons as $reason) {
            ChangeReason::query()->firstOrCreate(['name' => $reason['name']], $reason);
        }
    }
}
