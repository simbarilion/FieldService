<?php

namespace Tests\Unit;

use App\Enums\SpecialistPresence;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SpecialistPresenceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialistPresenceResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_when_no_active_field_tickets(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::Assigned]);

        $this->assertSame(SpecialistPresence::Free, (new SpecialistPresenceResolver)->for($s));
    }

    public function test_on_site_beats_en_route(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::EnRoute, 'number' => 1001]);
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::InProgress, 'number' => 1002]);

        $this->assertSame(SpecialistPresence::OnSite, (new SpecialistPresenceResolver)->for($s));
    }

    public function test_awaiting_act_is_finishing_act(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::AwaitingAct]);

        $this->assertSame(SpecialistPresence::FinishingAct, (new SpecialistPresenceResolver)->for($s));
    }
}
