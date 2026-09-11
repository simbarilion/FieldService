<?php

namespace Tests\Feature\Field;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_sees_own_ticket_in_week_calendar(): void
    {
        $me = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        Ticket::factory()->create([
            'specialist_id' => $me->id,
            'planned_at' => '2026-09-14 09:00:00',
            'number' => 1542,
            'status' => TicketStatus::Assigned,
        ]);
        Ticket::factory()->create([
            'specialist_id' => $other->id,
            'planned_at' => '2026-09-14 11:00:00',
            'number' => 1543,
            'status' => TicketStatus::Assigned,
        ]);

        $this->actingAs($me)
            ->get('/field/calendar?view=week&date=2026-09-14')
            ->assertOk()
            ->assertSee('1542')
            ->assertDontSee('1543')
            ->assertSee('пн 14.09')
            ->assertSee('Назад')
            ->assertSee('Вперёд')
            ->assertSee('День')
            ->assertSee('Неделя')
            ->assertSee('calendar-agenda', false)
            ->assertDontSee('>Специалист</th>', false);
    }

    public function test_specialist_day_calendar_lists_hours_vertically(): void
    {
        $me = User::factory()->specialist()->create();
        Ticket::factory()->create([
            'specialist_id' => $me->id,
            'planned_at' => '2026-09-14 09:00:00',
            'number' => 1542,
            'status' => TicketStatus::Assigned,
        ]);

        $this->actingAs($me)
            ->get('/field/calendar?view=day&date=2026-09-14')
            ->assertOk()
            ->assertSee('1542')
            ->assertSee('09:00')
            ->assertSee('calendar-agenda', false)
            ->assertDontSee('>Специалист</th>', false);
    }

    public function test_dispatcher_cannot_open_field_calendar(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)->get('/field/calendar')->assertForbidden();
    }

    public function test_field_nav_links_calendar_and_today(): void
    {
        $me = User::factory()->specialist()->create();

        $this->actingAs($me)
            ->get('/field/today')
            ->assertOk()
            ->assertSee('>Календарь</a>', false)
            ->assertSee(route('field.calendar', absolute: false), false)
            ->assertSee('>Сегодня</a>', false);
    }
}
