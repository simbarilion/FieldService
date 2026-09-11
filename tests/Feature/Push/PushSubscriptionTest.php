<?php

namespace Tests\Feature\Push;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_can_store_push_subscription(): void
    {
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)
            ->postJson(route('field.push-subscriptions.store'), [
                'endpoint' => 'https://push.example/device-1',
                'keys' => [
                    'p256dh' => 'public-key',
                    'auth' => 'auth-token',
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $specialist->id,
            'endpoint' => 'https://push.example/device-1',
            'p256dh' => 'public-key',
            'auth' => 'auth-token',
        ]);
    }

    public function test_storing_same_endpoint_updates_keys(): void
    {
        $specialist = User::factory()->specialist()->create();
        PushSubscription::query()->create([
            'user_id' => $specialist->id,
            'endpoint' => 'https://push.example/device-1',
            'p256dh' => 'old',
            'auth' => 'old',
        ]);

        $this->actingAs($specialist)
            ->postJson(route('field.push-subscriptions.store'), [
                'endpoint' => 'https://push.example/device-1',
                'keys' => [
                    'p256dh' => 'new-public',
                    'auth' => 'new-auth',
                ],
            ])
            ->assertOk();

        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertDatabaseHas('push_subscriptions', [
            'p256dh' => 'new-public',
            'auth' => 'new-auth',
        ]);
    }

    public function test_dispatcher_cannot_store_field_push_subscription(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)
            ->postJson(route('field.push-subscriptions.store'), [
                'endpoint' => 'https://push.example/office',
                'keys' => ['p256dh' => 'a', 'auth' => 'b'],
            ])
            ->assertForbidden();
    }

    public function test_today_shows_enable_notifications_button(): void
    {
        config(['webpush.vapid_public' => 'test-public-key']);
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)
            ->get(route('field.today'))
            ->assertOk()
            ->assertSee('Включить уведомления о новых заказах')
            ->assertSee('test-public-key', false)
            ->assertSee('/field/today', false);
    }
}
