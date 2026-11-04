<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $adminUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            User::factory()->make([
                'name' => 'Test',
                'surnames' => 'User',
                'email' => 'test@example.com',
                'role' => 'ADMINISTRADOR',
                'status' => true,
            ])->toArray()
        );

        $adminUser->syncRoles(['ADMINISTRADOR']);
        $adminUser->forceFill(['role' => 'ADMINISTRADOR', 'status' => true])->save();

        $this->call(SyncUserRolesSeeder::class);

        $this->call([
            UbigeoSeeder::class,
            BrandSeeder::class,
            BrandModelSeeder::class,
            VehicleTypeSeeder::class,
            ColorSeeder::class,
            VehicleSeeder::class,
            VehicleImageSeeder::class,
            ZoneSeeder::class,
            HolidaySeeder::class,
            ChangeReasonSeeder::class,
        ]);
    }
}
