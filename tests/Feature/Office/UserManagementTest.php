<?php

namespace Tests\Feature\Office;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_specialist(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post('/users', [
            'name' => 'Иван',
            'email' => 'ivan@fs.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'specialist',
            'phone' => '',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'ivan@fs.test',
            'role' => 'specialist',
        ]);
    }

    public function test_dispatcher_cannot_create_user(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)->post('/users', [
            'name' => 'X',
            'email' => 'x@fs.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'specialist',
        ])->assertForbidden();
    }

    public function test_dispatcher_cannot_open_users(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)->get('/users')->assertForbidden();
    }

    public function test_manager_cannot_deactivate_self(): void
    {
        $manager = User::factory()->manager()->create([
            'name' => 'Анна',
            'email' => 'anna@fs.test',
        ]);

        $this->actingAs($manager)->put('/users/'.$manager->id, [
            'name' => 'Анна',
            'email' => 'anna@fs.test',
            'role' => 'manager',
            'phone' => '',
            'is_active' => '0',
        ])->assertForbidden();

        $this->assertTrue($manager->fresh()->is_active);
    }

    public function test_manager_can_set_employee_password(): void
    {
        $manager = User::factory()->manager()->create();
        $specialist = User::factory()->specialist()->create([
            'email' => 'ivan@fs.test',
            'password' => 'old-password',
        ]);

        $this->actingAs($manager)->put('/users/'.$specialist->id, [
            'name' => $specialist->name,
            'email' => $specialist->email,
            'role' => 'specialist',
            'phone' => '',
            'is_active' => '1',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertRedirect();

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'ivan@fs.test',
            'password' => 'new-password',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_employee_edit_explains_password_change(): void
    {
        $manager = User::factory()->manager()->create();
        $dispatcher = User::factory()->dispatcher()->create(['name' => 'Ольга']);

        $this->actingAs($manager)
            ->get('/users/'.$dispatcher->id.'/edit')
            ->assertOk()
            ->assertSee('Новый пароль')
            ->assertSee('Повторите новый пароль')
            ->assertSee('password-box', false)
            ->assertSee('name="new_password"', false)
            ->assertSee('name="new_password_confirmation"', false)
            ->assertSee('Если пароль менять не нужно');
    }
}
