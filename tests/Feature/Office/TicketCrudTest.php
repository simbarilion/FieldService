<?php

namespace Tests\Feature\Office;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\WorkTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_creates_ticket_with_number_from_1001(): void
    {
        $this->seed(WorkTypeSeeder::class);
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id]);
        $type = WorkType::query()->where('code', 'conditioning')->firstOrFail();

        $this->actingAs($dispatcher)->post('/tickets', [
            'client_id' => $client->id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'description' => 'Диагностика кондиционера',
            'planned_at' => '2026-09-14 09:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'number' => 1001,
            'description' => 'Диагностика кондиционера',
            'status' => TicketStatus::New->value,
            'created_by' => $dispatcher->id,
        ]);
    }

    public function test_specialist_cannot_list_office_tickets(): void
    {
        $specialist = User::factory()->specialist()->create();
        $this->actingAs($specialist)->get('/tickets')->assertForbidden();
    }

    public function test_specialist_cannot_view_foreign_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $owner->id]);

        $this->actingAs($other)->get('/tickets/'.$ticket->id)->assertForbidden();
    }

    public function test_overdue_filter_returns_only_overdue(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->subHour(),
            'number' => 1001,
        ]);
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->addHour(),
            'number' => 1002,
        ]);

        $this->actingAs($dispatcher)
            ->get('/tickets?overdue=1')
            ->assertOk()
            ->assertSee('1001')
            ->assertDontSee('1002');
    }

    public function test_cannot_edit_plan_after_en_route(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'description' => 'Старое',
        ]);

        $this->actingAs($dispatcher)
            ->put('/tickets/'.$ticket->id, [
                'description' => 'Новое',
                'planned_at' => now()->addDay()->format('Y-m-d H:i'),
            ])
            ->assertForbidden();
    }
}
