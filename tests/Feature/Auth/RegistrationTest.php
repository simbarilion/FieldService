<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_user_can_register_as_manager(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('руководител', false);

        $this->post('/register', [
            'name' => 'Анна Руководитель',
            'email' => 'anna@company.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'anna@company.test',
            'role' => UserRole::Manager->value,
            'is_active' => true,
        ]);
    }

    public function test_registration_is_closed_when_users_exist(): void
    {
        User::factory()->manager()->create();

        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Чужой',
            'email' => 'intruder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'intruder@example.com',
        ]);
    }

    public function test_login_hides_register_when_users_exist(): void
    {
        User::factory()->dispatcher()->create();

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Регистрация');
    }

    public function test_login_shows_register_only_when_no_users(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Регистрация');
    }
}
