<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_is_redirected_to_today_after_login(): void
    {
        $user = User::factory()->specialist()->create([
            'email' => 'ivan@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'ivan@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/field/today');
        $this->assertAuthenticatedAs($user);
    }

    public function test_dispatcher_is_redirected_to_dashboard_after_login(): void
    {
        User::factory()->dispatcher()->create([
            'email' => 'disp@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->post('/login', [
            'email' => 'disp@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->dispatcher()->create([
            'email' => 'off@example.com',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'off@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }
}
