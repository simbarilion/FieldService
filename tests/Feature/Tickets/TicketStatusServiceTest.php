<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_assigns_specialist_and_writes_event(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::New, 'specialist_id' => null]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $specialist);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
        $this->assertTrue($ticket->specialist_id === $specialist->id);
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::Assigned->value,
        ]);
    }

    public function test_specialist_can_mark_en_route_on_own_ticket(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::EnRoute);

        $this->assertSame(TicketStatus::EnRoute, $ticket->fresh()->status);
    }

    public function test_specialist_cannot_transition_foreign_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $owner->id,
        ]);

        $this->expectException(DomainException::class);
        app(TicketStatusService::class)->transition($ticket, $other, TicketStatus::EnRoute);
    }

    public function test_specialist_cannot_skip_or_go_back(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $specialist->id,
        ]);

        $this->expectException(DomainException::class);
        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::Arrived);
    }

    public function test_duplicate_transition_is_ignored(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::EnRoute);

        $this->assertSame(TicketStatus::EnRoute, $ticket->fresh()->status);
        $this->assertSame(0, $ticket->events()->count());
    }

    public function test_arrival_stores_distance_when_coordinates_present(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);
        $ticket->site->update(['lat' => 53.3474, 'lng' => 83.7784]);

        app(TicketStatusService::class)->transition(
            $ticket,
            $specialist,
            TicketStatus::Arrived,
            53.3474,
            83.7784,
        );

        $event = $ticket->events()->where('to_status', TicketStatus::Arrived->value)->firstOrFail();
        $this->assertNotNull($event->lat);
        $this->assertSame(0, $event->distance_m);
    }

    public function test_arrival_without_gps_still_succeeds(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::Arrived);

        $event = $ticket->events()->where('to_status', TicketStatus::Arrived->value)->firstOrFail();
        $this->assertNull($event->lat);
        $this->assertNull($event->distance_m);
        $this->assertSame(TicketStatus::Arrived, $ticket->fresh()->status);
    }

    public function test_reassign_from_en_route_resets_to_assigned(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $first = User::factory()->specialist()->create();
        $second = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $first->id,
        ]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $second);

        $ticket->refresh();
        $this->assertSame($second->id, $ticket->specialist_id);
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
    }

    public function test_reassign_from_awaiting_act_keeps_status(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $first = User::factory()->specialist()->create();
        $second = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::AwaitingAct,
            'specialist_id' => $first->id,
        ]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $second);

        $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
        $this->assertSame($second->id, $ticket->fresh()->specialist_id);
    }
}
