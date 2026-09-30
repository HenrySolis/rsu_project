<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['Sedán', 'Vehículo de tres volúmenes, pensado para uso familiar y ciudad.'],
            ['SUV', 'Vehículo utilitario deportivo, más alto y con mayor despeje.'],
            ['Hatchback', 'Auto compacto con portón trasero y buen manejo urbano.'],
            ['Pickup', 'Camioneta con platón, orientada a carga y trabajo.'],
            ['Coupé', 'Vehículo de dos puertas con línea deportiva.'],
            ['Van', 'Vehículo de pasajeros o carga con amplio espacio interior.'],
            ['Camioneta', 'Carrocería amplia para pasajeros y equipaje.'],
            ['Deportivo', 'Vehículo de alto rendimiento y diseño aerodinámico.'],
        ];

        foreach ($types as [$name, $description]) {
            VehicleType::updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
