<?php

namespace Database\Seeders;

use App\Models\UbigeoDistrict;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $district = UbigeoDistrict::query()
            ->with('province.department')
            ->where('code', config('zones.default_district_code', '140105'))
            ->first();

        if (! $district) {
            return;
        }

        $department = $district->province->department->name;
        $province = $district->province->name;
        $districtName = $district->name;

        $zones = [
            [
                'name' => 'Zona de prueba',
                'description' => 'Zona para manual',
                'average_waste' => 120.50,
                'coordinates' => [
                    ['latitude' => -6.7518, 'longitude' => -79.8488],
                    ['latitude' => -6.7536, 'longitude' => -79.8422],
                    ['latitude' => -6.7574, 'longitude' => -79.8446],
                    ['latitude' => -6.7558, 'longitude' => -79.8504],
                    ['latitude' => -6.7506, 'longitude' => -79.8496],
                ],
            ],
            [
                'name' => 'Zona Los Cedros',
                'description' => 'Sector residencial norte',
                'average_waste' => 98.25,
                'coordinates' => [
                    ['latitude' => -6.7418, 'longitude' => -79.8462],
                    ['latitude' => -6.7438, 'longitude' => -79.8384],
                    ['latitude' => -6.7486, 'longitude' => -79.8408],
                    ['latitude' => -6.7464, 'longitude' => -79.8476],
                ],
            ],
            [
                'name' => 'Zona San Agustín',
                'description' => 'Corredor comercial',
                'average_waste' => 145.00,
                'coordinates' => [
                    ['latitude' => -6.7436, 'longitude' => -79.8334],
                    ['latitude' => -6.7478, 'longitude' => -79.8288],
                    ['latitude' => -6.7522, 'longitude' => -79.8340],
                    ['latitude' => -6.7488, 'longitude' => -79.8388],
                ],
            ],
            [
                'name' => 'Zona Centro JLO',
                'description' => 'Núcleo urbano',
                'average_waste' => 210.75,
                'coordinates' => [
                    ['latitude' => -6.7548, 'longitude' => -79.8396],
                    ['latitude' => -6.7576, 'longitude' => -79.8352],
                    ['latitude' => -6.7612, 'longitude' => -79.8404],
                    ['latitude' => -6.7584, 'longitude' => -79.8448],
                ],
            ],
            [
                'name' => 'Zona La Victoria Sur',
                'description' => 'Área de recolección sur',
                'average_waste' => 87.40,
                'coordinates' => [
                    ['latitude' => -6.7624, 'longitude' => -79.8468],
                    ['latitude' => -6.7656, 'longitude' => -79.8416],
                    ['latitude' => -6.7694, 'longitude' => -79.8472],
                    ['latitude' => -6.7662, 'longitude' => -79.8520],
                ],
            ],
            [
                'name' => 'Zona El Bosque',
                'description' => 'Sector este del distrito',
                'average_waste' => 132.10,
                'coordinates' => [
                    ['latitude' => -6.7578, 'longitude' => -79.8296],
                    ['latitude' => -6.7618, 'longitude' => -79.8252],
                    ['latitude' => -6.7660, 'longitude' => -79.8310],
                    ['latitude' => -6.7626, 'longitude' => -79.8360],
                ],
            ],
        ];

        foreach ($zones as $zoneData) {
            Zone::updateOrCreate(
                ['name' => $zoneData['name']],
                [
                    'department' => $department,
                    'province' => $province,
                    'district' => $districtName,
                    'ubigeo_district_id' => $district->id,
                    'description' => $zoneData['description'],
                    'average_waste' => $zoneData['average_waste'],
                    'status' => 'Activo',
                    'coordinates' => $zoneData['coordinates'],
                ]
            );
        }
    }
}
