<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UbigeoSeeder extends Seeder
{
    public function run(): void
    {
        $dataPath = __DIR__.'/data/';
        $departments = $this->readJson($dataPath.'1_ubigeo_departamentos.json');
        $provinces = $this->readJson($dataPath.'2_ubigeo_provincias.json');
        $districts = $this->readJson($dataPath.'3_ubigeo_distritos.json');

        DB::table('ubigeo_departments')->upsert(
            array_map(fn (array $row) => [
                'id' => $row['id'],
                'name' => $row['departamento'],
                'code' => $row['ubigeo'],
                'created_at' => now(),
                'updated_at' => now(),
            ], $departments),
            ['id'],
            ['name', 'code', 'updated_at']
        );

        foreach (array_chunk($provinces, 500) as $chunk) {
            DB::table('ubigeo_provinces')->upsert(
                array_map(fn (array $row) => [
                    'id' => $row['id'],
                    'name' => $row['provincia'],
                    'code' => $row['ubigeo'],
                    'department_id' => $row['departamento_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $chunk),
                ['id'],
                ['name', 'code', 'department_id', 'updated_at']
            );
        }

        foreach (array_chunk($districts, 500) as $chunk) {
            DB::table('ubigeo_districts')->upsert(
                array_map(fn (array $row) => [
                    'id' => $row['id'],
                    'name' => $row['distrito'],
                    'code' => $row['ubigeo'],
                    'province_id' => $row['provincia_id'],
                    'department_id' => $row['departamento_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $chunk),
                ['id'],
                ['name', 'code', 'province_id', 'department_id', 'updated_at']
            );
        }

        $this->linkExistingZones();
    }

    private function readJson(string $path): array
    {
        $document = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $rows = reset($document);

        if (! is_array($rows)) {
            throw new \UnexpectedValueException('El archivo UBIGEO no contiene una lista de registros: '.$path);
        }

        return $rows;
    }

    private function linkExistingZones(): void
    {
        $districts = DB::table('ubigeo_districts as districts')
            ->join('ubigeo_provinces as provinces', 'provinces.id', '=', 'districts.province_id')
            ->join('ubigeo_departments as departments', 'departments.id', '=', 'districts.department_id')
            ->get([
                'districts.id',
                'districts.name as district',
                'provinces.name as province',
                'departments.name as department',
            ]);

        $districtIds = $districts->keyBy(fn (object $row) => $this->locationKey($row->department, $row->province, $row->district));

        Zone::whereNull('ubigeo_district_id')->chunkById(200, function ($zones) use ($districtIds) {
            foreach ($zones as $zone) {
                $district = $districtIds->get($this->locationKey($zone->department, $zone->province, $zone->district));
                if ($district) {
                    $zone->update(['ubigeo_district_id' => $district->id]);
                }
            }
        });
    }

    private function locationKey(string $department, string $province, string $district): string
    {
        return collect([$department, $province, $district])
            ->map(fn (string $name) => Str::ascii(mb_strtolower(trim($name))))
            ->implode('|');
    }
}
