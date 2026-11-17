<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RsuAuthorization;
use App\Support\RsuUserPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RsuPermissionsLiveScenarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_test_user_scenario_colors_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'role' => 'ADMINISTRADOR',
        ]);
        $user->syncRoles(['ADMINISTRADOR']);
        RsuUserPermissions::syncFromRole($user, 'ADMINISTRADOR');

        $this->actingAs($user)->get(route('admin.colors.index'))->assertOk();

        $user->syncPermissions(
            collect(RsuAuthorization::directPermissionNames($user))
                ->reject(fn ($name) => str_starts_with($name, 'colors.'))
                ->values()
                ->all()
        );
        RsuAuthorization::forgetUserCache($user->fresh());

        $user = $user->fresh();
        $this->assertFalse(RsuAuthorization::userCan($user, 'colors.view'));
        $this->assertFalse(RsuAuthorization::userCan($user, 'colors.edit'));

        $this->actingAs($user)->get(route('admin.colors.index'))->assertForbidden();
        $this->actingAs($user)->postJson(route('admin.colors.store'), [
            'name' => 'Negro',
            'hex' => '#000000',
        ])->assertForbidden();

        $sessionPerms = $this->actingAs($user)->getJson(route('admin.session.permissions'));
        $sessionPerms->assertOk();
        $this->assertNotContains('colors.view', $sessionPerms->json('permissions'));
    }
}
