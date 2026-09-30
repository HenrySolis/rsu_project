<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use Illuminate\Database\Seeder;

class BrandModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $models = [
            'Toyota' => [
                ['Corolla', 'Sedán compacto de uso familiar.'],
                ['Hilux', 'Pickup para trabajo y carretera.'],
                ['RAV4', 'SUV mediana de cinco plazas.'],
            ],
            'Hyundai' => [
                ['Tucson', 'SUV urbana con buen espacio interior.'],
                ['Accent', 'Sedán económico para ciudad.'],
            ],
            'Kia' => [
                ['Sportage', 'SUV compacta de la línea Kia.'],
                ['Rio', 'Auto compacto para uso diario.'],
            ],
            'Honda' => [
                ['Civic', 'Sedán reconocido por su eficiencia.'],
                ['CR-V', 'SUV familiar de Honda.'],
            ],
            'Nissan' => [
                ['Sentra', 'Sedán mediano para ciudad y ruta.'],
                ['Frontier', 'Pickup de trabajo de Nissan.'],
            ],
            'Ford' => [
                ['Ranger', 'Pickup mediana de la marca Ford.'],
                ['Explorer', 'SUV grande para siete pasajeros.'],
            ],
            'Chevrolet' => [
                ['Onix', 'Hatchback compacto de Chevrolet.'],
                ['Tracker', 'SUV urbana de entrada.'],
            ],
            'Mazda' => [
                ['Mazda 3', 'Sedán con enfoque en manejo.'],
                ['CX-5', 'SUV mediana de Mazda.'],
            ],
        ];

        foreach ($models as $brandName => $items) {
            $brand = Brand::where('name', $brandName)->first();

            if (! $brand) {
                continue;
            }

            foreach ($items as [$name, $description]) {
                BrandModel::updateOrCreate(
                    ['brand_id' => $brand->id, 'name' => $name],
                    ['description' => $description]
                );
            }
        }
    }
}
