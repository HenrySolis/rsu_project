<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RsuPermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_user_without_colors_view_cannot_open_colors_index(): void
    {
        $user = User::factory()->create();
        $user->syncPermissions(['users.view']);

        $this->actingAs($user)
            ->get(route('admin.colors.index'))
            ->assertForbidden();
    }

    public function test_user_with_colors_view_can_open_but_not_create(): void
    {
        $user = User::factory()->create();
        $user->syncPermissions(['colors.view']);

        $this->actingAs($user)
            ->get(route('admin.colors.index'))
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('admin.colors.store'), [
                'name' => 'Rojo',
                'hex' => '#ff0000',
            ])
            ->assertForbidden();
    }

    public function test_users_manage_required_for_permissions_screen(): void
    {
        $admin = User::factory()->create();
        $admin->syncPermissions(['users.view', 'users.edit']);

        $target = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.permissions.edit', $target->id))
            ->assertForbidden();
    }

    public function test_role_alone_does_not_grant_access_without_direct_permissions(): void
    {
        $user = User::factory()->create(['role' => 'ADMINISTRADOR']);
        $user->syncRoles(['ADMINISTRADOR']);
        $user->syncPermissions([]);

        $this->actingAs($user)
            ->get(route('admin.colors.index'))
            ->assertForbidden();
    }
}
