<?php

namespace Tests\Feature\Tickets;

use App\Enums\PhotoKind;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCloseTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_without_act_photo_fails(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = $this->readyTicket($me);

        $this->actingAs($me)->post('/tickets/'.$ticket->id.'/close')->assertSessionHasErrors();
        $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
    }

    public function test_close_with_full_set_writes_event(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = $this->readyTicket($me, withAct: true);

        $this->actingAs($me)->post('/tickets/'.$ticket->id.'/close')->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertSame($me->id, $ticket->closed_by);
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::Closed->value,
        ]);
    }

    public function test_dispatcher_can_close_with_full_set(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = $this->readyTicket($specialist, withAct: true);

        $this->actingAs($dispatcher)->post('/tickets/'.$ticket->id.'/close')->assertRedirect();
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
    }

    public function test_close_without_act_returns_json_missing_list(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = $this->readyTicket($me);

        $this->actingAs($me)
            ->postJson('/tickets/'.$ticket->id.'/close')
            ->assertStatus(422)
            ->assertJsonPath('missing', ['нет фото акта'])
            ->assertJsonFragment(['message' => 'Нельзя закрыть: нет фото акта']);
    }

    public function test_foreign_specialist_cannot_close(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = $this->readyTicket($owner, withAct: true);

        $this->actingAs($other)->post('/tickets/'.$ticket->id.'/close')->assertForbidden();
        $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
    }

    private function readyTicket(User $specialist, bool $withAct = false): Ticket
    {
        $ticket = Ticket::factory()->create([
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::AwaitingAct,
        ]);

        $ticket->report()->create(['comment' => 'Работа выполнена.']);
        $this->addPhoto($ticket, $specialist, PhotoKind::Before);
        $this->addPhoto($ticket, $specialist, PhotoKind::After);

        if ($withAct) {
            $this->addPhoto($ticket, $specialist, PhotoKind::Act);
        }

        return $ticket;
    }

    private function addPhoto(Ticket $ticket, User $uploader, PhotoKind $kind): void
    {
        $ticket->photos()->create([
            'kind' => $kind,
            'path' => 'tickets/'.$ticket->id.'/'.$kind->value.'/photo.jpg',
            'uploaded_by' => $uploader->id,
        ]);
    }
}
