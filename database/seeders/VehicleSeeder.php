<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rows = [
            ['VH-001', 'Corolla XEI', 2024, 450, 50, 470, 5, 'Sedán familiar de uso diario.', 'Sedán', 'Toyota', 'Corolla', 'Blanco'],
            ['VH-002', 'Hilux SR', 2023, 1000, 80, 0, 5, 'Pickup para carga y carretera.', 'Pickup', 'Toyota', 'Hilux', 'Gris'],
            ['VH-003', 'RAV4 Limited', 2024, 580, 55, 580, 5, 'SUV mediana para ciudad y viaje.', 'SUV', 'Toyota', 'RAV4', 'Negro'],
            ['VH-004', 'Tucson GLS', 2022, 620, 54, 620, 5, 'SUV urbana de Hyundai.', 'SUV', 'Hyundai', 'Tucson', 'Azul'],
            ['VH-005', 'Civic Touring', 2024, 430, 47, 430, 5, 'Sedán eficiente de Honda.', 'Sedán', 'Honda', 'Civic', 'Plata'],
            ['VH-006', 'Ranger XLT', 2023, 1200, 80, 0, 5, 'Pickup mediana de Ford.', 'Pickup', 'Ford', 'Ranger', 'Rojo'],
        ];

        foreach ($rows as [$code, $name, $year, $load, $fuel, $compact, $occupants, $description, $type, $brandName, $modelName, $colorName]) {
            $brand = Brand::where('name', $brandName)->first();
            $model = BrandModel::where('name', $modelName)->where('brand_id', $brand?->id)->first();
            $vehicleType = VehicleType::where('name', $type)->first();
            $color = Color::where('name', $colorName)->first();

            if (! $brand || ! $model || ! $vehicleType || ! $color) {
                continue;
            }

            Vehicle::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'year' => $year,
                    'load_capacity' => $load,
                    'fuel_capacity' => $fuel,
                    'compact_capacity' => $compact,
                    'occupant_capacity' => $occupants,
                    'description' => $description,
                    'type_id' => $vehicleType->id,
                    'brand_id' => $brand->id,
                    'model_id' => $model->id,
                    'color_id' => $color->id,
                ]
            );
        }
    }
}
