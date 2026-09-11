<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_home_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_home_redirects_manager_to_dashboard(): void
    {
        $user = User::factory()->manager()->create();

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }

    public function test_home_redirects_specialist_to_today(): void
    {
        $user = User::factory()->specialist()->create();

        $this->actingAs($user)->get('/')->assertRedirect('/field/today');
    }

    public function test_login_page_links_to_register_only_when_empty(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Регистрация')
            ->assertSee(route('register', absolute: false))
            ->assertDontSee('Нет учётки?');

        User::factory()->manager()->create();

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Регистрация');
    }

    public function test_login_page_uses_outfit_and_figtree(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('outfit:', false)
            ->assertSee('figtree:', false)
            ->assertDontSee('playfair', false);
    }
}
