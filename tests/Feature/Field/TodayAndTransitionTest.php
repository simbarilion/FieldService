<?php

namespace Tests\Feature\Field;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodayAndTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_today_lists_only_own_jobs_for_today(): void
    {
        $me = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        Ticket::factory()->create([
            'specialist_id' => $me->id,
            'planned_at' => now()->setTime(9, 0),
            'number' => 1001,
            'status' => TicketStatus::Assigned,
        ]);
        Ticket::factory()->create([
            'specialist_id' => $other->id,
            'planned_at' => now()->setTime(10, 0),
            'number' => 1002,
            'status' => TicketStatus::Assigned,
        ]);
        Ticket::factory()->create([
            'specialist_id' => $me->id,
            'planned_at' => now()->addDay(),
            'number' => 1003,
            'status' => TicketStatus::Assigned,
        ]);

        $this->actingAs($me)->get('/field/today')
            ->assertOk()
            ->assertSee('1001')
            ->assertDontSee('1002')
            ->assertDontSee('1003');
    }

    public function test_specialist_posts_arrived_with_coordinates(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'specialist_id' => $me->id,
            'status' => TicketStatus::EnRoute,
        ]);
        $ticket->site->update(['lat' => 53.35, 'lng' => 83.78]);

        $this->actingAs($me)->post('/field/tickets/'.$ticket->id.'/transition', [
            'status' => TicketStatus::Arrived->value,
            'lat' => 53.35,
            'lng' => 83.78,
        ])->assertRedirect();

        $this->assertSame(TicketStatus::Arrived, $ticket->fresh()->status);
    }

    public function test_specialist_cannot_open_foreign_field_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'specialist_id' => $owner->id,
            'status' => TicketStatus::Assigned,
        ]);

        $this->actingAs($other)
            ->get('/field/tickets/'.$ticket->id)
            ->assertForbidden();
    }

    public function test_field_ticket_shows_yandex_route_from_coordinates(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'specialist_id' => $me->id,
            'status' => TicketStatus::Assigned,
        ]);
        $ticket->site->update(['lat' => 53.35, 'lng' => 83.78]);

        $this->actingAs($me)
            ->get('/field/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('https://yandex.ru/maps/?rtext=~53.35,83.78&rtt=auto');
    }

    public function test_field_ticket_uses_address_when_no_coordinates(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'specialist_id' => $me->id,
            'status' => TicketStatus::Assigned,
        ]);
        $ticket->site->update([
            'lat' => null,
            'lng' => null,
            'address' => 'г. Барнаул, пр. Ленина, 1',
        ]);

        $this->actingAs($me)
            ->get('/field/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('https://yandex.ru/maps/?text='.rawurlencode('г. Барнаул, пр. Ленина, 1'));
    }
}
