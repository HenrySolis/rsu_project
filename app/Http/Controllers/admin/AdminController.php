<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Color;
use App\Models\Vehicle;
use App\Models\VehicleType;

class AdminController extends Controller
{
    public function index()
    {
        $now = now()->timezone('America/Lima');
        $hour = $now->hour;

        $greeting = match (true) {
            $hour < 5 => 'Buenas noches',
            $hour < 12 => 'Buenos días',
            $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $userName = trim(strtok(auth()->user()->name ?? 'equipo', ' '));

        return view('admin.index', [
            'greeting' => $greeting,
            'greetingTyping' => [
                ['text' => $greeting.',', 'order' => 0],
                ['text' => $userName, 'order' => 1, 'emphasis' => true],
            ],
            'today' => strtoupper($now->locale('es')->isoFormat('dddd D [de] MMMM')),
            'userName' => $userName,
            'heroBg' => $this->publicImage('Fondo Bienvendia.png'),
            'vehicleTotal' => Vehicle::count(),
            'stats' => [
                [
                    'icon' => 'bi-tags',
                    'tone' => 'blue',
                    'value' => Brand::count(),
                    'title' => 'Marcas',
                    'desc' => 'Fabricantes registrados',
                    'href' => url('admin/brands'),
                ],
                [
                    'icon' => 'bi-box-seam',
                    'tone' => 'violet',
                    'value' => BrandModel::count(),
                    'title' => 'Modelos',
                    'desc' => 'Líneas registradas',
                    'href' => url('admin/brandmodels'),
                ],
                [
                    'icon' => 'bi-truck-flatbed',
                    'tone' => 'green',
                    'value' => VehicleType::count(),
                    'title' => 'Tipos',
                    'desc' => 'Sedán, SUV, pickup y más',
                    'href' => url('admin/vehicletypes'),
                ],
                [
                    'icon' => 'bi-palette',
                    'tone' => 'orange',
                    'value' => Color::count(),
                    'title' => 'Colores',
                    'desc' => 'Colores disponibles',
                    'href' => url('admin/settings'),
                ],
            ],
            'quickLinks' => [
                ['icon' => 'bi-tags', 'tone' => 'blue', 'title' => 'Marcas', 'desc' => 'Fabricantes y su imagen', 'href' => url('admin/brands')],
                ['icon' => 'bi-box-seam', 'tone' => 'violet', 'title' => 'Modelos', 'desc' => 'La línea de cada marca', 'href' => url('admin/brandmodels')],
                ['icon' => 'bi-truck-flatbed', 'tone' => 'green', 'title' => 'Tipos', 'desc' => 'Sedán, pickup, SUV y más', 'href' => url('admin/vehicletypes')],
                ['icon' => 'bi-palette', 'tone' => 'orange', 'title' => 'Colores', 'desc' => 'Paleta del catálogo', 'href' => url('admin/settings')],
            ],
            'showcaseVehicles' => $this->showcaseVehicles(),
        ]);
    }

    private function showcaseVehicles(): array
    {
        $items = [
            ['file' => 'Toyota.jpg', 'brand' => 'Toyota', 'model' => 'RAV4', 'type' => 'SUV', 'year' => '2024', 'color' => 'Blanco', 'color_hex' => '#f8fafc'],
            ['file' => 'Toyota 2.jpg', 'brand' => 'Toyota', 'model' => 'Corolla', 'type' => 'Sedán', 'year' => '2024', 'color' => 'Plata', 'color_hex' => '#cbd5e1'],
            ['file' => 'Toyota 3.jpg', 'brand' => 'Toyota', 'model' => 'Yaris', 'type' => 'Hatchback', 'year' => '2023', 'color' => 'Naranja', 'color_hex' => '#ea580c'],
            ['file' => 'Toyota 4.jpg', 'brand' => 'Toyota', 'model' => 'Corolla Cross', 'type' => 'SUV', 'year' => '2025', 'color' => 'Blanco', 'color_hex' => '#f8fafc'],
            ['file' => 'nissan.jpg', 'brand' => 'Nissan', 'model' => 'Kicks', 'type' => 'SUV', 'year' => '2024', 'color' => 'Azul', 'color_hex' => '#2563eb'],
            ['file' => 'nisan.jpg', 'brand' => 'Nissan', 'model' => 'Kicks', 'type' => 'SUV', 'year' => '2023', 'color' => 'Rojo', 'color_hex' => '#dc2626'],
            ['file' => 'nisa 3.jpg', 'brand' => 'Nissan', 'model' => 'X-Trail', 'type' => 'SUV', 'year' => '2024', 'color' => 'Gris', 'color_hex' => '#64748b'],
            ['file' => 'ct.jpg', 'brand' => 'Chevrolet', 'model' => 'Spark', 'type' => 'Hatchback', 'year' => '2023', 'color' => 'Celeste', 'color_hex' => '#06b6d4'],
            ['file' => 'ct 2.jpg', 'brand' => 'Chevrolet', 'model' => 'Onix', 'type' => 'Sedán', 'year' => '2024', 'color' => 'Plata', 'color_hex' => '#94a3b8'],
            ['file' => 'ct 3.jpg', 'brand' => 'Chevrolet', 'model' => 'Captiva', 'type' => 'SUV', 'year' => '2024', 'color' => 'Rojo', 'color_hex' => '#dc2626'],
            ['file' => 'ct  4.jpg', 'brand' => 'Chevrolet', 'model' => 'Sail', 'type' => 'Hatchback', 'year' => '2024', 'color' => 'Amarillo', 'color_hex' => '#eab308'],
        ];

        return array_map(fn (array $item) => [
            'photo' => $this->publicImage($item['file']),
            'brand' => $item['brand'],
            'model' => $item['model'],
            'name' => trim($item['brand'].' '.$item['model']),
            'type' => $item['type'],
            'year' => $item['year'],
            'color' => $item['color'],
            'color_hex' => $item['color_hex'],
            'url' => url('admin/vehicles'),
        ], $items);
    }

    private function publicImage(string $file): string
    {
        return asset('images/'.rawurlencode($file));
    }
}
