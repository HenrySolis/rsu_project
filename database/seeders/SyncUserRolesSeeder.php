<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SyncUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->each(function (User $user) {
            $role = $user->role ?: 'ADMINISTRADOR';
            $user->syncRoles([$role]);
        });
    }
}
