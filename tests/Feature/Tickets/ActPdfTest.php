<?php

namespace Tests\Feature\Tickets;

use App\Enums\MaterialUnit;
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
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Assigned]);

        $this->actingAs($dispatcher)
            ->get('/tickets/'.$ticket->id.'/act.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame(TicketStatus::Assigned, $ticket->fresh()->status);
    }

    public function test_pdf_can_be_generated_without_report(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Assigned]);

        $this->actingAs($dispatcher)
            ->get('/tickets/'.$ticket->id.'/act.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_act_template_leaves_comment_blank_and_adds_five_empty_material_rows(): void
    {
        $ticket = Ticket::factory()->create();
        $ticket->report()->create(['comment' => 'Секретный отчёт для системы']);
        $ticket->materials()->create([
            'name' => 'Фильтр',
            'quantity' => 2,
            'unit' => MaterialUnit::Pcs,
        ]);
        $ticket->load(['client', 'site', 'workType', 'specialist', 'report', 'materials']);

        $html = view('acts.ticket', [
            'ticket' => $ticket,
            'company' => 'FieldService',
            'times' => [
                'created' => $ticket->created_at,
                'assigned' => null,
                'arrived' => null,
                'finished' => null,
            ],
        ])->render();

        $this->assertStringNotContainsString('Секретный отчёт для системы', $html);
        $this->assertStringContainsString('act-comment-blank', $html);
        $this->assertStringContainsString('Фильтр', $html);
        $this->assertSame(5, substr_count($html, 'class="blank-material"'));
    }

    public function test_cancelled_ticket_cannot_get_pdf(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Cancelled]);

        $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertForbidden();
    }

    public function test_office_ticket_shows_print_act_block_after_assign(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Assigned]);

        $this->actingAs($dispatcher)
            ->get('/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSeeInOrder([
                'Назначить специалиста',
                'Распечатать акт',
                'Материалы',
                'Статус вручную',
                'Отменить заявку',
                'Фото',
                'Отчёт',
            ]);
    }
}
