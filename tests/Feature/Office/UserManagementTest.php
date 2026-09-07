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
}
