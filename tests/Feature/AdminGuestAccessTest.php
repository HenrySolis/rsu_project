<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGuestAccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_guest_is_redirected_to_login_from_admin(): void
    {
        $this->get(route('admin.index'))
            ->assertRedirect(route('login'));
    }

    public function test_logout_redirects_to_login(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.index'))
            ->assertRedirect(route('login'));
    }
}
