<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RsuUserPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_store_user_syncs_model_has_roles(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@test.com',
            'role' => 'ADMINISTRADOR',
        ]);
        $admin->syncRoles(['ADMINISTRADOR']);
        RsuUserPermissions::syncFromRole($admin, 'ADMINISTRADOR');

        $response = $this->actingAs($admin)->postJson(route('admin.users.store'), [
            'name' => 'Carlos',
            'surnames' => 'Diaz Vidarte',
            'dni' => '42331348',
            'email' => 'carlos@test.com',
            'password' => 'secret12',
            'role' => 'CONTROL DE PERSONAL',
            'status' => '1',
        ]);

        $response->assertOk();

        $user = User::where('email', 'carlos@test.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('CONTROL DE PERSONAL'));
        $this->assertDatabaseHas('model_has_roles', [
            'model_type' => User::class,
            'model_id' => $user->id,
            'role_id' => Role::findByName('CONTROL DE PERSONAL', 'web')->id,
        ]);
        $this->assertTrue($user->hasDirectPermission('employees.view'));
    }

    public function test_permissions_page_and_update(): void
    {
        $admin = User::factory()->create(['role' => 'ADMINISTRADOR']);
        $admin->syncRoles(['ADMINISTRADOR']);
        RsuUserPermissions::syncFromRole($admin, 'ADMINISTRADOR');

        $target = User::factory()->create([
            'email' => 'perm@test.com',
            'role' => 'CONTROL DE PERSONAL',
        ]);
        $target->syncRoles(['CONTROL DE PERSONAL']);

        $this->actingAs($admin)
            ->get(route('admin.users.permissions.edit', $target->id))
            ->assertOk()
            ->assertSee('Permisos de Usuario');

        $this->actingAs($admin)
            ->postJson(route('admin.users.permissions.update', $target->id), [
                'permissions' => ['colors.view', 'colors.create'],
            ])
            ->assertOk();

        $target->refresh();
        $this->assertTrue($target->hasDirectPermission('colors.view'));
        $this->assertTrue($target->hasDirectPermission('colors.create'));
    }
}
