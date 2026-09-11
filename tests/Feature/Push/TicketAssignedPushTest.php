<?php

namespace Tests\Feature\Push;

use App\Enums\TicketStatus;
use App\Models\PushSubscription;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Push\PushTransport;
use App\Services\Push\RecordingPushTransport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TicketAssignedPushTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigning_ticket_sends_push_to_specialist(): void
    {
        $transport = new RecordingPushTransport;
        $this->app->instance(PushTransport::class, $transport);

        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::New,
            'specialist_id' => null,
            'number' => 1542,
            'planned_at' => Carbon::parse('2026-09-14 10:00:00'),
        ]);
        $ticket->client->update(['name' => 'ООО «Альфа»']);
        $ticket->site->update(['address' => 'г. Барнаул, ул. Попова, 125']);

        PushSubscription::query()->create([
            'user_id' => $specialist->id,
            'endpoint' => 'https://push.example/specialist',
            'p256dh' => 'p256dh-key',
            'auth' => 'auth-key',
        ]);

        $this->actingAs($dispatcher)
            ->post(route('tickets.assign', $ticket), ['specialist_id' => $specialist->id])
            ->assertRedirect();

        $this->assertCount(1, $transport->sent);
        $this->assertSame($specialist->id, $transport->sent[0]['user_id']);
        $this->assertSame('Новый заказ №1542', $transport->sent[0]['title']);
        $this->assertSame("ООО «Альфа»\nг. Барнаул, ул. Попова, 125\n14.09.2026 10:00", $transport->sent[0]['body']);
        $this->assertSame('/field/today', $transport->sent[0]['url']);
    }

    public function test_assign_succeeds_without_subscription(): void
    {
        $transport = new RecordingPushTransport;
        $this->app->instance(PushTransport::class, $transport);

        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::New, 'specialist_id' => null]);

        $this->actingAs($dispatcher)
            ->post(route('tickets.assign', $ticket), ['specialist_id' => $specialist->id])
            ->assertRedirect();

        $this->assertSame($specialist->id, $ticket->fresh()->specialist_id);
        $this->assertSame([], $transport->sent);
    }

    public function test_reassign_notifies_only_the_new_specialist(): void
    {
        $transport = new RecordingPushTransport;
        $this->app->instance(PushTransport::class, $transport);

        $dispatcher = User::factory()->dispatcher()->create();
        $first = User::factory()->specialist()->create();
        $second = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $first->id,
        ]);

        PushSubscription::query()->create([
            'user_id' => $first->id,
            'endpoint' => 'https://push.example/first',
            'p256dh' => 'a',
            'auth' => 'b',
        ]);
        PushSubscription::query()->create([
            'user_id' => $second->id,
            'endpoint' => 'https://push.example/second',
            'p256dh' => 'c',
            'auth' => 'd',
        ]);

        $this->actingAs($dispatcher)
            ->post(route('tickets.assign', $ticket), ['specialist_id' => $second->id])
            ->assertRedirect();

        $this->assertCount(1, $transport->sent);
        $this->assertSame($second->id, $transport->sent[0]['user_id']);
    }

    public function test_push_failure_does_not_block_assignment(): void
    {
        $this->app->instance(PushTransport::class, new class implements PushTransport
        {
            public function send(User $user, string $title, string $body, string $url): void
            {
                throw new \RuntimeException('push down');
            }
        });

        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::New, 'specialist_id' => null]);

        PushSubscription::query()->create([
            'user_id' => $specialist->id,
            'endpoint' => 'https://push.example/x',
            'p256dh' => 'a',
            'auth' => 'b',
        ]);

        $this->actingAs($dispatcher)
            ->post(route('tickets.assign', $ticket), ['specialist_id' => $specialist->id])
            ->assertRedirect();

        $this->assertSame($specialist->id, $ticket->fresh()->specialist_id);
    }
}
