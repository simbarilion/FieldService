<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_is_not_available(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_forgot_password_cannot_be_submitted(): void
    {
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();
    }

    public function test_reset_password_page_is_not_available(): void
    {
        $this->get('/reset-password/example-token')->assertNotFound();
    }

    public function test_login_page_does_not_link_to_forgot_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Забыли пароль')
            ->assertDontSee('/forgot-password');
    }
}
