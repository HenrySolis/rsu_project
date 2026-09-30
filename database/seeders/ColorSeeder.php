<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $colors = [
            ['Blanco', '#f8fafc'],
            ['Negro', '#111827'],
            ['Gris', '#94a3b8'],
            ['Plata', '#cbd5e1'],
            ['Rojo', '#dc2626'],
            ['Azul', '#2563eb'],
        ];

        foreach ($colors as [$name, $hex]) {
            Color::updateOrCreate(['name' => $name], ['hex' => $hex]);
        }
    }
}
