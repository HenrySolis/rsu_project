<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $directory = public_path('images/brands');
        File::ensureDirectoryExists($directory);

        $brands = [
            ['name' => 'Toyota', 'description' => 'Marca japonesa de vehículos de pasajeros y comerciales.', 'color' => '#EB0A1E', 'file' => 'toyota.svg'],
            ['name' => 'Hyundai', 'description' => 'Fabricante surcoreano de automóviles y SUV.', 'color' => '#002C5F', 'file' => 'hyundai.svg'],
            ['name' => 'Kia', 'description' => 'Marca surcoreana enfocada en diseño y movilidad.', 'color' => '#05141F', 'file' => 'kia.svg'],
            ['name' => 'Honda', 'description' => 'Fabricante japonés de autos, motos y motores.', 'color' => '#E40521', 'file' => 'honda.svg'],
            ['name' => 'Nissan', 'description' => 'Marca japonesa con línea de sedanes y camionetas.', 'color' => '#C3002F', 'file' => 'nissan.svg'],
            ['name' => 'Ford', 'description' => 'Fabricante estadounidense de autos y pickups.', 'color' => '#003478', 'file' => 'ford.svg'],
            ['name' => 'Chevrolet', 'description' => 'Marca estadounidense de vehículos familiares y deportivos.', 'color' => '#1A1A1A', 'file' => 'chevrolet.svg'],
            ['name' => 'Mazda', 'description' => 'Fabricante japonés reconocido por su manejo y diseño.', 'color' => '#910A2D', 'file' => 'mazda.svg'],
        ];

        foreach ($brands as $brand) {
            $path = $directory.DIRECTORY_SEPARATOR.$brand['file'];
            File::put($path, $this->logoSvg($brand['name'], $brand['color']));

            Brand::updateOrCreate(
                ['name' => $brand['name']],
                [
                    'description' => $brand['description'],
                    'logo' => '/images/brands/'.$brand['file'],
                ]
            );
        }
    }

    private function logoSvg(string $name, string $color): string
    {
        $label = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="160" height="80" viewBox="0 0 160 80">
            <rect width="160" height="80" rx="12" fill="{$color}"/>
            <text x="80" y="48" text-anchor="middle" font-family="Arial, sans-serif" font-size="20" font-weight="700" fill="#ffffff">{$label}</text>
        </svg>
        SVG;
    }
}
