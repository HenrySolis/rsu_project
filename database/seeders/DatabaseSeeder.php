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
        // User::factory(10)->create();

        $testUser = User::query()->where('email', 'test@example.com')->first();
        if (! $testUser) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'role' => 'ADMINISTRADOR',
                'status' => true,
            ]);
        } elseif (mb_strtoupper(trim((string) $testUser->role)) !== 'ADMINISTRADOR') {
            $testUser->forceFill(['role' => 'ADMINISTRADOR'])->save();
        }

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
            ShiftSeeder::class,
            ChangeReasonSeeder::class,
            RolesAndPermissionsSeeder::class,
            SyncUserRolesSeeder::class,
            DemoMobileSeeder::class,
        ]);
    }
}
