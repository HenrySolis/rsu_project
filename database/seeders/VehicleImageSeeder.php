<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class VehicleImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $directory = public_path('images/vehicles');
        File::ensureDirectoryExists($directory);

        $views = [
            ['suffix' => 'frente', 'label' => 'Frente'],
            ['suffix' => 'lateral', 'label' => 'Lateral'],
        ];

        Vehicle::query()->orderBy('code')->each(function (Vehicle $vehicle) use ($directory, $views) {
            $color = $vehicle->color?->hex ?: '#334155';

            foreach ($views as $index => $view) {
                $file = strtolower($vehicle->code).'-'.$view['suffix'].'.svg';
                File::put(
                    $directory.DIRECTORY_SEPARATOR.$file,
                    $this->photoSvg($vehicle->name, $view['label'], $color)
                );

                VehicleImage::updateOrCreate(
                    [
                        'vehicle_id' => $vehicle->id,
                        'path' => '/images/vehicles/'.$file,
                    ],
                    ['position' => $index + 1]
                );
            }
        });
    }

    private function photoSvg(string $name, string $label, string $color): string
    {
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360">
  <rect width="640" height="360" fill="#e2e8f0"/>
  <rect x="36" y="48" width="568" height="264" rx="24" fill="{$color}"/>
  <rect x="70" y="150" width="500" height="90" rx="28" fill="#f8fafc"/>
  <circle cx="180" cy="248" r="28" fill="#0f172a"/>
  <circle cx="460" cy="248" r="28" fill="#0f172a"/>
  <text x="320" y="118" text-anchor="middle" fill="#ffffff" font-family="Arial, sans-serif" font-size="28" font-weight="700">{$name}</text>
  <text x="320" y="202" text-anchor="middle" fill="#334155" font-family="Arial, sans-serif" font-size="18">{$label}</text>
</svg>
SVG;
    }
}
