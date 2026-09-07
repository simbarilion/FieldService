<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TicketOverdueTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_planned_open_ticket_is_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertTrue($ticket->isOverdue(Carbon::parse('2026-09-07 10:01:00')));
    }

    public function test_closed_ticket_is_not_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Closed,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertFalse($ticket->isOverdue(Carbon::parse('2026-09-07 12:00:00')));
    }

    public function test_cancelled_ticket_is_not_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Cancelled,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertFalse($ticket->isOverdue(Carbon::parse('2026-09-07 12:00:00')));
    }
}
