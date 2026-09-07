<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_generating_pdf_does_not_close_ticket(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::AwaitingAct]);
        $ticket->report()->create(['comment' => 'Очистка внутреннего блока.']);

        $this->actingAs($dispatcher)
            ->get('/tickets/'.$ticket->id.'/act.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
    }

    public function test_pdf_requires_comment(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);

        $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertStatus(422);
    }

    public function test_cancelled_ticket_cannot_get_pdf(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Cancelled]);
        $ticket->report()->create(['comment' => 'x']);

        $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertForbidden();
    }
}
