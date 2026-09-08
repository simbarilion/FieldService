<?php

namespace Tests\Feature\Office;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_sees_today_metrics_and_specialists(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ivan = User::factory()->specialist()->create(['name' => 'Иван Полевой']);

        Ticket::factory()->create([
            'status' => TicketStatus::New,
            'number' => 1001,
        ]);
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->addHour(),
            'number' => 1002,
        ]);
        Ticket::factory()->create([
            'status' => TicketStatus::Closed,
            'closed_at' => now(),
            'planned_at' => now()->subHour(),
            'number' => 1003,
        ]);
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->subHour(),
            'number' => 1004,
        ]);
        Ticket::factory()->create([
            'specialist_id' => $ivan->id,
            'status' => TicketStatus::InProgress,
            'planned_at' => now()->addHour(),
            'number' => 1005,
        ]);

        $this->actingAs($dispatcher)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Новых заявок')
            ->assertSee('В работе')
            ->assertSee('Завершено')
            ->assertSee('Просрочено')
            ->assertViewHas('metrics', function (array $metrics): bool {
                return $metrics['new'] === 1
                    && $metrics['in_work'] === 3
                    && $metrics['closed'] === 1
                    && $metrics['overdue'] === 1;
            })
            ->assertSee('Иван Полевой')
            ->assertSee('На объекте');
    }

    public function test_specialist_cannot_open_dashboard(): void
    {
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)->get('/dashboard')->assertForbidden();
    }

    public function test_manager_can_open_dashboard(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/dashboard')->assertOk();
    }

    public function test_dashboard_shows_awaiting_act_and_today_plan(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        Ticket::factory()->create([
            'status' => TicketStatus::AwaitingAct,
            'number' => 1099,
            'planned_at' => now()->addHour(),
        ]);

        $this->actingAs($dispatcher)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ожидают акт')
            ->assertSee('На сегодня')
            ->assertSee('1099')
            ->assertViewHas('queues', function (array $queues): bool {
                return $queues['awaiting_act_count'] === 1
                    && $queues['planned_today'] >= 1;
            });
    }

    public function test_office_nav_logout_is_a_submit_button(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('>Выйти</button>', false)
            ->assertDontSee('href="'.url('/logout').'"', false);
    }
}
