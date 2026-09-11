<?php

namespace Tests\Feature\Office;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_week_view_shows_ticket_on_planned_day(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        Ticket::factory()->create([
            'planned_at' => '2026-09-14 09:00:00',
            'number' => 1542,
            'status' => TicketStatus::Assigned,
        ]);

        $this->actingAs($dispatcher)
            ->get('/calendar?view=week&date=2026-09-14')
            ->assertOk()
            ->assertSee('1542')
            ->assertSee('пн 14.09')
            ->assertSee('вт 15.09')
            ->assertSee('вс 20.09');
    }

    public function test_cancelled_tickets_are_hidden_from_calendar(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        Ticket::factory()->create([
            'planned_at' => '2026-09-14 09:00:00',
            'number' => 1542,
            'status' => TicketStatus::Cancelled,
        ]);

        $this->actingAs($dispatcher)
            ->get('/calendar?view=day&date=2026-09-14')
            ->assertOk()
            ->assertDontSee('1542');
    }

    public function test_specialist_cannot_open_calendar(): void
    {
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)->get('/calendar')->assertForbidden();
    }
}
